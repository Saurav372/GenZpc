<?php

namespace Tests\Feature;

use App\DeliveryFailure;
use App\EventConsumer;
use App\ExecutionProfile;
use App\FoundationHealth;
use App\FoundationTick;
use App\OutboxStore;
use App\ReleaseReadiness;
use App\SharedDelivery;
use App\StaffAccess;
use App\StaffAccounts;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class TickProbe implements ShouldQueue
{
    public function handle(): void
    {
        DB::table('cache')->insert(['key' => 'probe', 'value' => 'processed', 'expiration' => time() + 600]);
    }
}
class TickFailureProbe implements ShouldQueue
{
    public int $tries = 1;

    public function handle(): void
    {
        throw new \RuntimeException('confidential provider error');
    }
}
class SharedCronTest extends TestCase
{
    use RefreshDatabase;

    private EventConsumer $sink;

    protected function setUp(): void
    {
        parent::setUp();
        config(['foundation.execution_mode' => 'shared_cron', 'queue.default' => 'database', 'foundation.consumers' => ['probe' => ['class' => EventConsumer::class]]]);
        Http::preventStrayRequests();
        Mail::fake();
        $this->sink = new class implements EventConsumer
        {
            public array $effects = [];

            public int $calls = 0;

            public string $failure = '';

            public function deliver(string $eventKey, string $subject, array $references): void
            {
                $this->calls++;
                if ($this->failure === 'reject') {
                    throw new DeliveryFailure(false);
                }
                if ($this->failure === 'busy') {
                    throw new DeliveryFailure(true);
                }
                $this->effects[$eventKey] ??= $subject;
                if ($this->failure === 'lost') {
                    throw new \RuntimeException('lost acknowledgement');
                }
            }
        };
        $this->app->instance(EventConsumer::class, $this->sink);
    }

    private function enqueue(string $key, array $refs = []): void
    {
        DB::transaction(fn () => app(OutboxStore::class)->enqueue($key, 'probe', 'reference', $refs, now()));
    }

    public function test_tick_refuses_unsafe_profiles_and_release_stays_closed(): void
    {
        $this->assertTrue(ExecutionProfile::valid());
        foreach (['execution_mode' => 'unknown', 'cron_minutes' => 1, 'tick_jobs' => 51, 'tick_seconds' => 0, 'bounded_worker' => true] as $setting => $bad) {
            $old = config("foundation.$setting");
            config(["foundation.$setting" => $bad]);
            $this->assertContains('execution profile', app(ReleaseReadiness::class)->issues());
            $this->artisan('foundation:tick')->assertExitCode(1);
            config(["foundation.$setting" => $old]);
        }
        config(['queue.failed.driver' => 'null']);
        $this->artisan('foundation:tick')->assertExitCode(1);
        config(['queue.failed.driver' => 'database-uuids']);
        $this->app['env'] = 'production';
        try {
            config(['foundation.enabled' => false]);
            $this->assertFalse(app(FoundationTick::class)->run());
            $this->get('https://genzpc.com/')->assertStatus(503);
        } finally {
            $this->app['env'] = 'testing';
        }
        config(['foundation.execution_mode' => 'worker']);
        $this->artisan('foundation:tick')->assertExitCode(1);
        $this->assertDatabaseCount('foundation_ticks', 0);
    }

    public function test_only_bounded_work_is_claimed_and_lock_blocks_competitor(): void
    {
        config(['foundation.tick_jobs' => 2]);
        foreach (['one', 'two', 'three'] as $key) {
            $this->enqueue($key);
        }
        $lock = Cache::lock(FoundationTick::Lock, 180);
        $this->assertTrue($lock->get());
        try {
            $this->artisan('foundation:tick')->assertExitCode(1);
        } finally {
            $lock->release();
        }
        $this->assertSame(0, $this->sink->calls);
        $this->artisan('foundation:tick')->assertSuccessful();
        $this->assertSame(2, $this->sink->calls);
        $this->assertDatabaseHas('outbox_events', ['event_key' => 'three', 'state' => 'pending', 'attempts' => 0]);
        $this->assertDatabaseCount('jobs', 0);
        $this->travel(45)->minutes();
        $this->artisan('foundation:tick')->assertSuccessful();
        $this->assertSame(3, $this->sink->calls);
        $this->assertDatabaseHas('foundation_ticks', ['state' => 'overlap']);
    }

    public function test_tick_reserves_time_for_last_job_and_never_preleases_the_remainder(): void
    {
        $this->enqueue('first');
        $this->enqueue('next');
        $tick = new class(app(OutboxStore::class), app(SharedDelivery::class), app(StaffAccess::class)) extends FoundationTick
        {
            private int $n = 0;

            protected function seconds(): float
            {
                return $this->n++ < 3 ? 0 : 31;
            }
        };
        $this->assertTrue($tick->run());
        $this->assertSame(1, $this->sink->calls);
        $this->assertDatabaseHas('outbox_events', ['event_key' => 'next', 'attempts' => 0]);
    }

    public function test_recovers_abandoned_queue_reservation_and_outbox_lease(): void
    {
        $this->enqueue('recover');
        $store = app(OutboxStore::class);
        $lease = $store->claim(now(), 180);
        $queue = Queue::connection('database');
        $queue->push(new TickProbe);
        $job = $queue->pop();
        DB::table('foundation_ticks')->insert(['state' => 'running', 'started_at' => now()]);
        DB::table('jobs')->where('id', $job->getJobId())->update(['reserved_at' => time() - 100]);
        $this->travel(15)->minutes();
        $this->artisan('foundation:tick')->assertSuccessful();
        $this->assertDatabaseHas('foundation_ticks', ['state' => 'interrupted']);
        $this->assertDatabaseHas('foundation_ticks', ['state' => 'completed', 'recovered' => 2, 'processed' => 2]);
        $this->assertDatabaseHas('cache', ['key' => 'probe']);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertFalse($store->acknowledge($lease->id, $lease->lease_token, now()));
        $this->assertDatabaseHas('outbox_events', ['event_key' => 'recover', 'state' => 'sent']);
    }

    public function test_failed_job_is_recorded_without_sensitive_exception_details(): void
    {
        Queue::connection('database')->push(new TickFailureProbe);
        $this->artisan('foundation:tick')->assertSuccessful();
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 1);
        $this->assertStringNotContainsString('confidential provider error', DB::table('failed_jobs')->value('exception'));
        $this->assertSame('critical', app(FoundationHealth::class)->snapshot()['status']);
    }

    public function test_transient_retries_are_bounded_and_permanent_failures_stop(): void
    {
        $this->sink->failure = 'busy';
        $this->enqueue('failed');
        $tick = app(FoundationTick::class);
        foreach ([15, 30, 60, 120] as $i => $minutes) {
            $this->assertTrue($tick->run());
            $this->assertSame($i + 1, $this->sink->calls);
            $this->travel($minutes - 1)->minutes();
            $tick->run();
            $this->assertSame($i + 1, $this->sink->calls);
            $this->travel(1)->minutes();
        }
        $tick->run();
        $this->assertDatabaseHas('outbox_events', ['event_key' => 'failed', 'state' => 'failed', 'attempts' => 5]);
        $this->sink->failure = 'reject';
        $this->enqueue('invalid');
        $tick->run();
        $this->assertDatabaseHas('outbox_events', ['event_key' => 'invalid', 'state' => 'failed', 'attempts' => 1]);
        $this->assertSame('critical', app(FoundationHealth::class)->snapshot()['status']);
    }

    public function test_lost_acknowledgement_reuses_key_with_idempotent_consumer(): void
    {
        $this->enqueue('unique');
        $this->sink->failure = 'lost';
        app(FoundationTick::class)->run();
        $this->sink->failure = '';
        $this->travel(15)->minutes();
        app(FoundationTick::class)->run();
        $this->assertSame(2, $this->sink->calls);
        $this->assertSame(['unique' => 'reference'], $this->sink->effects);
        $this->assertDatabaseHas('outbox_events', ['state' => 'sent']);
    }

    public function test_staff_authority_is_rechecked_during_tick(): void
    {
        $this->seed();
        $accounts = app(StaffAccounts::class);
        $owner = $accounts->create('owner@example.test', 'Owner', Str::random(24));
        $staff = $accounts->create('sales@example.test', 'Sales', Str::random(24), $owner);
        $accounts->change($owner, 'assign', 'sales_executive', $staff->id, true);
        config(['foundation.consumers' => ['probe' => ['class' => EventConsumer::class, 'permission' => 'quotes.verify']]]);
        $this->enqueue('quote', ['actor_id' => $staff->id]);
        $accounts->change($owner, 'assign', 'sales_executive', $staff->id, false);
        $this->artisan('foundation:tick')->assertSuccessful();
        $this->assertSame(0, $this->sink->calls);
        $this->assertDatabaseHas('audit_events', ['action' => 'delivery.denied']);
    }

    public function test_hourly_cleanup_catches_up_and_health_flags_missed_runs(): void
    {
        $health = app(FoundationHealth::class);
        $this->assertSame('critical', $health->snapshot()['status']);
        $tick = app(FoundationTick::class);
        $tick->run();
        $this->assertSame('ok', $health->snapshot()['status']);
        DB::table('verification_challenges')->insert(['id' => Str::uuid(), 'purpose' => 'reset', 'context_digest' => Str::random(64), 'proof_digest' => Str::random(64), 'expires_at' => now()->addMinutes(5)]);
        $this->travel(21)->minutes();
        $this->assertSame('warning', $health->snapshot()['status']);
        $this->travel(15)->minutes();
        $this->assertSame('critical', $health->snapshot()['status']);
        $tick->run();
        $this->assertDatabaseCount('verification_challenges', 1);
        $this->travel(40)->minutes();
        $tick->run();
        $this->assertDatabaseCount('verification_challenges', 0);
    }
}
