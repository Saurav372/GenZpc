<?php

namespace Tests\Feature;

use App\Challenges;
use App\DeliveryFailure;
use App\FoundationHealth;
use App\FoundationTick;
use App\Models\User;
use App\NotificationGateway;
use App\SharedDelivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ImmediateDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private NotificationGateway $sink;

    protected function setUp(): void
    {
        parent::setUp();
        config(['foundation.execution_mode' => 'shared_cron', 'queue.default' => 'database']);
        Http::preventStrayRequests();
        Mail::fake();
        $this->sink = new class implements NotificationGateway
        {
            public array $calls = [];

            public string $mode = 'ok';

            public function send(string $destination, string $purpose, string $message, string $key): void
            {
                $this->calls[] = [$destination, $purpose, $message, $key, DB::transactionLevel()];
                if ($this->mode === 'timeout') {
                    throw new \RuntimeException('sensitive failure '.$destination.' '.$message);
                }
                if ($this->mode === 'reject') {
                    throw new DeliveryFailure(false);
                }
                if ($this->mode === 'busy') {
                    throw new DeliveryFailure(true);
                }
            }
        };
        $this->app->instance(NotificationGateway::class, $this->sink);
        $this->app->instance('foundation.whatsapp', $this->sink);
    }

    public function test_otp_waits_for_outer_commit_never_enters_queue_and_is_single_use(): void
    {
        $proof = app(Challenges::class);
        $email = 'recipient@example.test';
        $level = DB::transactionLevel();
        DB::beginTransaction();
        $id = $proof->issue('register', $email, '');
        $this->assertCount(0, $this->sink->calls);
        DB::commit();
        $this->assertCount(1, $this->sink->calls);
        [$to,$purpose,$message,$key,$depth] = $this->sink->calls[0];
        $this->assertSame([$email, 'register', $id, $level], [$to, $purpose, $key, $depth]);
        preg_match('/code: (\d{6})/', $message, $match);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('outbox_events', 0);
        $this->assertDatabaseHas('foundation_deliveries', ['id' => $id, 'state' => 'accepted', 'recipient' => null]);
        $proof->consume($id, $match[1], 'register', $email, '');
        $this->postJson('https://genzpc.com/account/register', ['email' => $email, 'challenge' => $id, 'code' => $match[1], 'name' => 'Test', 'password' => str_repeat('x', 18)])->assertUnprocessable();
        Mail::assertNothingSent();
    }

    public function test_cooldown_returns_an_opaque_id_without_a_second_submission(): void
    {
        $proof = app(Challenges::class);
        $first = $proof->issue('register', 'buyer@example.test', '');
        $blocked = $proof->issue('register', 'buyer@example.test', '');
        $this->assertNotSame($first, $blocked);
        $this->assertDatabaseMissing('verification_challenges', ['id' => $blocked]);
        $this->assertCount(1, $this->sink->calls);
    }

    public function test_rollback_prevents_dispatch_and_durable_retry(): void
    {
        DB::beginTransaction();
        app(Challenges::class)->issue('reset', 'buyer@example.test', '1');
        app(SharedDelivery::class)->register(fake()->uuid(), 'buyer@example.test', 'notice');
        DB::rollBack();
        $this->assertCount(0, $this->sink->calls);
        $this->assertDatabaseCount('foundation_deliveries', 0);
        $this->assertDatabaseCount('verification_challenges', 0);
    }

    public function test_expired_or_superseded_proofs_are_never_sent(): void
    {
        $proof = app(Challenges::class);
        DB::beginTransaction();
        $first = $proof->issue('mobile', '+919876543210', '1');
        $this->travel(61)->seconds();
        $second = $proof->issue('mobile', '+919876543210', '1');
        DB::commit();
        $this->assertCount(1, $this->sink->calls);
        $this->assertSame($second, $this->sink->calls[0][3]);
        $this->assertDatabaseHas('foundation_deliveries', ['id' => $first, 'state' => 'expired']);
        DB::beginTransaction();
        $late = $proof->issue('register', 'late@example.test', '');
        $this->travel(6)->minutes();
        DB::commit();
        $this->assertDatabaseHas('foundation_deliveries', ['id' => $late, 'state' => 'expired']);
        $this->assertCount(1, $this->sink->calls);
    }

    public function test_provider_failures_are_generic_redacted_and_never_replayed_by_cron(): void
    {
        foreach (['timeout' => 'uncertain', 'reject' => 'failed', 'busy' => 'failed'] as $mode => $state) {
            $this->sink->mode = $mode;
            $email = $mode.'@example.test';
            $res = $this->postJson('https://genzpc.com/account/challenge', ['purpose' => 'register', 'destination' => $email])->assertOk();
            $id = $res->json('challenge');
            $res->assertExactJson(['challenge' => $id]);
            $this->assertDatabaseHas('foundation_deliveries', ['id' => $id, 'state' => $state, 'recipient' => null]);
            $this->assertSame($state === 'failed', DB::table('verification_challenges')->where('id', $id)->value('used_at') !== null);
        }
        $this->postJson('https://genzpc.com/account/challenge', ['purpose' => 'reset', 'destination' => 'missing@example.test'])->assertOk()->assertJsonStructure(['challenge']);
        $this->assertSame('critical', app(FoundationHealth::class)->snapshot()['status']);
        $this->travel(15)->minutes();
        $this->assertTrue(app(FoundationTick::class)->run());
        $this->assertCount(3, $this->sink->calls);
        $stored = DB::table('audit_events')->get()->toJson().DB::table('foundation_deliveries')->get()->toJson();
        $this->assertStringNotContainsString('@example.test', $stored);
        $this->assertStringNotContainsString('sensitive failure', $stored);
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_notice_survives_contact_removal_and_retries_with_same_key(): void
    {
        $user = User::factory()->create();
        $email = 'old@example.test';
        DB::table('customer_contacts')->insert(['customer_id' => $user->id, 'kind' => 'email', 'normalized' => $email, 'verified_at' => now()]);
        $this->sink->mode = 'busy';
        DB::transaction(function () use ($user) {
            Challenges::notify($user->id);
            DB::table('customer_contacts')->where('customer_id', $user->id)->delete();
            $this->assertCount(0, $this->sink->calls);
        });
        $row = DB::table('foundation_deliveries')->first();
        $this->assertSame('pending', $row->state);
        $this->assertNotSame($email, $row->recipient);
        $this->sink->mode = 'ok';
        $tick = app(FoundationTick::class);
        $tick->run();
        $this->assertCount(1, $this->sink->calls);
        $this->travel(15)->minutes();
        $tick->run();
        $this->assertCount(2, $this->sink->calls);
        $this->assertSame($row->id, $this->sink->calls[1][3]);
        $this->assertSame($email, $this->sink->calls[1][0]);
        $this->assertDatabaseHas('foundation_deliveries', ['id' => $row->id, 'state' => 'accepted', 'recipient' => null, 'attempts' => 2]);
    }

    public function test_notice_exhaustion_stops_retries_and_discards_recipient(): void
    {
        $this->sink->mode = 'busy';
        $id = fake()->uuid();
        DB::transaction(fn () => app(SharedDelivery::class)->register($id, 'old@example.test', 'notice'));
        foreach ([15, 30, 60, 120, 120] as $minutes) {
            $this->travel($minutes)->minutes();
            $this->assertTrue(app(FoundationTick::class)->run());
        }
        $this->assertCount(5, $this->sink->calls);
        $this->assertDatabaseHas('foundation_deliveries', ['id' => $id, 'state' => 'failed', 'attempts' => 5, 'recipient' => null]);
    }

    public function test_uncertain_notice_and_abandoned_submission_require_review(): void
    {
        $this->sink->mode = 'timeout';
        $id = fake()->uuid();
        DB::transaction(fn () => app(SharedDelivery::class)->register($id, 'old@example.test', 'notice'));
        $this->assertDatabaseHas('foundation_deliveries', ['id' => $id, 'state' => 'uncertain']);
        DB::table('foundation_deliveries')->insert(['id' => fake()->uuid(), 'kind' => 'notice', 'channel' => 'email', 'state' => 'sending', 'available_at' => now(), 'updated_at' => now()]);
        $this->travel(15)->minutes();
        app(FoundationTick::class)->run();
        $this->assertSame(2, app(FoundationHealth::class)->snapshot()['uncertain']);
        $this->assertDatabaseHas('audit_events', ['action' => 'delivery.interrupted']);
        $this->assertCount(1, $this->sink->calls);
    }
}
