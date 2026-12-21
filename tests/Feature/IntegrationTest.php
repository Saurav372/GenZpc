<?php

namespace Tests\Feature;

use App\DispatchOutbox;
use App\EventConsumer;
use App\ExecutionProfile;
use App\OutboxStore;
use App\ProviderRegistry;
use App\SignedEvent;
use App\StaffAccounts;
use App\WebhookVerifier;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class IntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_verified_fresh_events_are_persisted_once(): void
    {
        $this->seed();
        $owner = app(StaffAccounts::class)->create('owner@example.test', 'Owner', Str::random(20));
        $url = 'https://api.genzpc.com/api/v1/webhooks/sandbox';
        config(['foundation.providers' => ['sandbox' => ['kind' => 'payment', 'secret_ref' => 'SANDBOX_KEY', 'verifier' => WebhookVerifier::class]]]);
        $this->app->instance(WebhookVerifier::class, new class implements SignedEvent, WebhookVerifier
        {
            private bool $stale = false;

            public function verify(object $provider, string $body, array $headers): ?SignedEvent
            {
                $this->stale = isset($headers['x-stale']);

                return ($headers['x-test'][0] ?? null) === 'valid' ? $this : null;
            }

            public function externalKey(): string
            {
                return 'event-1';
            }

            public function kind(): string
            {
                return 'test.received';
            }

            public function signedAt(): \DateTimeImmutable
            {
                return now()->subSeconds($this->stale ? 301 : 0)->toDateTimeImmutable();
            }

            public function sanitizedPayload(): array
            {
                return ['reference' => 'private-reference'];
            }
        });
        $this->postJson($url)->assertNotFound();
        app(ProviderRegistry::class)->configure($owner, 'sandbox', true, 0);
        $this->postJson($url)->assertUnauthorized();
        $this->postJson($url, [], ['X-Test' => 'valid', 'X-Stale' => '1'])->assertUnauthorized();
        $this->assertDatabaseCount('webhook_events', 0);
        for ($i = 0; $i < 2; $i++) {
            $this->postJson($url, [], ['X-Test' => 'valid'])->assertAccepted()->assertCookieMissing('__Host-genz_staff');
        }
        $this->assertDatabaseCount('webhook_events', 1);
        $this->assertDatabaseCount('outbox_events', 1);
        $payload = DB::table('webhook_events')->value('payload');
        $this->assertStringNotContainsString('private-reference', $payload);
        $this->assertSame(['reference' => 'private-reference'], decrypt($payload));
        $this->artisan(ExecutionProfile::shared() ? 'foundation:tick' : 'foundation:dispatch')->assertSuccessful();
        $this->assertDatabaseHas('webhook_events', ['state' => 'quarantined']);
        $this->assertDatabaseHas('audit_events', ['action' => 'webhook.quarantined']);
    }

    public function test_queued_action_checks_current_role_and_never_delivers_after_revocation(): void
    {
        $this->seed();
        $accounts = app(StaffAccounts::class);
        $owner = $accounts->create('owner@example.test', 'Owner', Str::random(20));
        $sales = $accounts->create('sales@example.test', 'Sales', Str::random(20), $owner);
        $accounts->change($owner, 'assign', 'sales_executive', $sales->id, true);
        $sink = $this->consumer();
        config(['foundation.consumers' => ['verify' => ['class' => EventConsumer::class, 'permission' => 'quotes.verify']]]);
        DB::transaction(fn () => app(OutboxStore::class)->enqueue('unique', 'verify', '42', ['actor_id' => $sales->id], now()));
        $accounts->change($owner, 'assign', 'sales_executive', $sales->id, false);
        $this->artisan(ExecutionProfile::shared() ? 'foundation:tick' : 'foundation:dispatch')->assertSuccessful();
        $this->assertSame(0, $sink->calls);
        $this->assertDatabaseHas('outbox_events', ['state' => 'failed']);
        $this->assertDatabaseHas('audit_events', ['action' => 'delivery.denied']);
    }

    public function test_scheduler_sweeps_only_expired_records(): void
    {
        $commands = collect(app(Schedule::class)->events())->pluck('command')->implode(' ');
        if (ExecutionProfile::shared()) {
            $this->assertStringContainsString('foundation:tick', $commands);
            $this->assertStringNotContainsString('foundation:dispatch', $commands);
            $this->assertStringNotContainsString('queue:work', $commands);
            $this->assertSame('*/15 * * * *', collect(app(Schedule::class)->events())->first()->expression);
        } else {
            $this->assertStringContainsString('foundation:cleanup', $commands);
            $this->assertStringContainsString('foundation:dispatch', $commands);
        }
        foreach ([-1, 1] as $minutes) {
            DB::table('verification_challenges')->insert(['id' => Str::uuid(), 'purpose' => 'reset', 'context_digest' => Str::random(64), 'proof_digest' => Str::random(64), 'expires_at' => now()->addMinutes($minutes)]);
        }
        $this->artisan('foundation:cleanup')->assertSuccessful();
        $this->assertDatabaseCount('verification_challenges', 1);
        $this->assertSame(1, DB::table('verification_challenges')->where('expires_at', '>', now())->count());
    }

    private function consumer(): EventConsumer
    {
        $sink = new class implements EventConsumer
        {
            public int $calls = 0;

            public function deliver(string $eventKey, string $subject, array $references): void
            {
                $this->calls++;
                if ($this->calls === 1) {
                    throw new \RuntimeException('temporary');
                }
            }
        };
        $this->app->instance(EventConsumer::class, $sink);

        return $sink;
    }

    public function test_dispatch_retries_transient_failure_then_acknowledges_once(): void
    {
        $sink = $this->consumer();
        config(['foundation.consumers' => ['notice' => ['class' => EventConsumer::class]]]);
        DB::transaction(fn () => app(OutboxStore::class)->enqueue('unique', 'notice', '42', [], now()));
        config(['foundation.execution_mode' => 'worker']);
        $dispatcher = app(DispatchOutbox::class);
        $this->assertSame(1, $dispatcher->run());
        $this->assertDatabaseHas('outbox_events', ['state' => 'pending']);
        $this->assertSame(0, $dispatcher->run());
        $this->travel(61)->seconds();
        $this->assertSame(1, $dispatcher->run());
        $this->assertDatabaseHas('outbox_events', ['state' => 'sent']);
        $this->assertSame(0, $dispatcher->run());
        $this->assertSame(2, $sink->calls);
    }
}
