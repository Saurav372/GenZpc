<?php

namespace Tests\Feature;

use App\MailGateway;
use App\ReleaseReadiness;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReleaseReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_host_is_rejected_and_homepage_is_customer_only(): void
    {
        $this->get('https://unknown.example.test/')->assertNotFound();
        $this->get('https://unknown.example.test/up')->assertNotFound();
        $this->get('https://api.genzpc.com/')->assertNotFound();
        $this->get('http://genzpc.com/')->assertForbidden();
        $this->get('https://genzpc.com/')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_private_storage_has_no_http_upload_or_download_route(): void
    {
        $this->get('https://genzpc.com/storage/private-test')->assertNotFound();
        $this->putJson('https://genzpc.com/storage/private-test')->assertNotFound();
    }

    public function test_closed_release_and_invalid_runtime_fail_before_provider_requests(): void
    {
        Http::fake();
        $this->app['env'] = 'production';
        try {
            config(['app.env' => 'production', 'foundation.enabled' => false]);
            $this->get('https://admin.genzpc.com/staff')->assertStatus(503)->assertDontSee('exception');
            config(['foundation.enabled' => true]);
            $this->get('https://genzpc.com/account')->assertStatus(503);
            $this->get('https://genzpc.com/up')->assertStatus(503);
            Http::assertNothingSent();
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_preflight_reports_categories_without_values(): void
    {
        // Explicitly break the static MariaDB fixture even when the test runner has a valid database.
        $fixture = [
            'app.env' => 'staging', 'app.key' => null, 'app.debug' => true, 'app.url' => 'https://wrong.invalid',
            'database.default' => 'mariadb', 'queue.failed.database' => 'mariadb',
            'database.connections.mariadb.database' => 'fixture_only', 'database.connections.mariadb.username' => 'example',
            'database.connections.mariadb.password' => null, 'session.driver' => 'array',
            'foundation.issuer' => '', 'foundation.audience' => '', 'mail.default' => 'array',
        ];
        $original = config()->getMany(array_keys($fixture));
        try {
            config($fixture);
            $checks = app(ReleaseReadiness::class);
            $this->assertSame(['environment', 'application key', 'environment host mapping', 'dedicated MariaDB configuration', 'database sessions, queue or cache', 'Cloudflare Access', 'authenticated TLS mail transport'], $checks->issues());
            $this->artisan('foundation:preflight')
                ->expectsOutput('Pending: application key')
                ->expectsOutput('Pending: dedicated MariaDB configuration')
                ->doesntExpectOutputToContain('fixture_only')
                ->assertExitCode(1);
        } finally {
            config($original);
        }
    }

    public static function profiles(): iterable
    {
        yield 'worker' => ['worker'];
        yield 'shared cron' => ['shared_cron'];
    }

    #[DataProvider('profiles')]
    public function test_release_checks_distinguish_hosts_and_reject_bounded_cron(string $profile): void
    {
        // Only exercise static checks. Keep the real test connection and restore its configuration.
        $fixture = [
            'foundation.execution_mode' => $profile, 'foundation.bounded_worker' => false,
            'foundation.customer' => 'genzpc.com', 'foundation.staff' => 'admin.genzpc.com', 'foundation.api' => 'api.genzpc.com',
            'queue.failed.database' => 'mariadb',
            'app.env' => 'production', 'app.debug' => false, 'app.url' => 'https://genzpc.com',
            'database.default' => 'mariadb', 'database.connections.mariadb.url' => null,
            'database.connections.mariadb.database' => 'example', 'database.connections.mariadb.username' => 'example',
            'database.connections.mariadb.password' => 'unused',
            'session.driver' => 'database', 'session.encrypt' => true, 'cache.default' => 'database', 'queue.default' => 'database',
            'foundation.issuer' => 'https://example.cloudflareaccess.com', 'foundation.audience' => 'unused',
            'mail.default' => 'smtp', 'mail.mailers.smtp.url' => null, 'mail.mailers.smtp.scheme' => 'smtps',
            'mail.mailers.smtp.host' => 'smtp.invalid', 'mail.mailers.smtp.port' => 465,
            'mail.mailers.smtp.username' => 'unused', 'mail.mailers.smtp.password' => 'unused', 'mail.from.address' => 'sender@example.invalid',
        ];
        $original = config()->getMany(array_keys($fixture));
        try {
            config($fixture);
            $checks = app(ReleaseReadiness::class);
            $this->assertSame([], $checks->issues());

            config(['database.connections.mariadb.password' => null]);
            $this->assertSame(['dedicated MariaDB configuration'], $checks->issues());
            config(['database.connections.mariadb.password' => 'unused', 'app.env' => 'staging', 'foundation.bounded_worker' => true]);
            $expected = ['environment host mapping'];
            if ($profile === 'shared_cron') {
                $expected[] = 'execution profile';
            }
            $expected[] = 'bounded worker incompatible with this release target';
            $this->assertSame($expected, $checks->issues());
            config(['foundation.customer' => 'staging.genzpc.com', 'foundation.staff' => 'admin-staging.genzpc.com', 'foundation.api' => 'api-staging.genzpc.com', 'app.url' => 'https://staging.genzpc.com', 'foundation.bounded_worker' => false]);
            $this->assertSame([], $checks->issues());
        } finally {
            config($original);
        }
    }

    public function test_no_unavailable_identity_challenges_or_phantom_delivery(): void
    {
        $this->get('https://genzpc.com/account')->assertOk()->assertDontSee('Sign in with linked WhatsApp');
        $this->postJson('https://genzpc.com/account/challenge', ['purpose' => 'google'])->assertStatus(503);
        $this->postJson('https://genzpc.com/account/challenge', ['purpose' => 'mobile', 'destination' => '+919876543210'])->assertStatus(503);
        $this->assertDatabaseCount('verification_challenges', 0);
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_no_delivery_through_log_fallback_or_unsecured_smtp(): void
    {
        Mail::fake();
        foreach (['log', 'array', 'failover', 'smtp'] as $driver) {
            config(['mail.default' => $driver, 'mail.mailers.smtp.require_tls' => false]);
            try {
                app(MailGateway::class)->send('test@example.test', 'notice', 'notice', 'test');
                $this->fail('Unsafe mail transport accepted.');
            } catch (\RuntimeException $e) {
                $this->assertSame('Configure a private mail transport.', $e->getMessage());
            }
        }
        Mail::assertNothingSent();
    }
}
