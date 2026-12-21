<?php

namespace Tests\Feature;

use Illuminate\Config\Repository;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;
use Tests\TestDatabaseGuard;

class TestDatabaseGuardTest extends TestCase
{
    private function configuration(): Repository
    {
        return new Repository([
            'app' => ['env' => 'testing'],
            'foundation' => ['enabled' => false],
            'database' => ['default' => 'mariadb', 'connections' => ['mariadb' => [
                'driver' => 'mariadb', 'host' => '127.0.0.1',
                'database' => 'genzpc_c1_test', 'username' => 'genzpc_c1_test_runner',
            ]]],
        ]);
    }

    private function identity(): object
    {
        return (object) ['db_name' => 'genzpc_c1_test', 'server_name' => 'fixture',
            'db_user' => 'genzpc_c1_test_runner', 'server_version' => '11.4-MariaDB'];
    }

    public function test_application_environment_must_be_testing_even_if_configuration_says_testing(): void
    {
        $this->app['env'] = 'staging';
        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('serial testing environment');
            TestDatabaseGuard::check($this->app);
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_local_mariadb_rejects_root_before_connecting(): void
    {
        $config = $this->configuration();
        $config->set('database.connections.mariadb.database', 'genz_c1_test');
        $config->set('database.connections.mariadb.username', 'root');
        $this->expectException(RuntimeException::class);
        TestDatabaseGuard::validate($config, 'genz_c1_test', 'fixture', fn () => $this->fail('Unexpected connection'));
    }

    public static function unsafeConfigurations(): iterable
    {
        foreach (['genzpc_c1_staging', 'genzpc_c1_production', 'other_test', 'GENZPC_C1_TEST'] as $database) {
            yield $database => ['database.connections.mariadb.database', $database];
        }
        foreach (['staging', 'production'] as $environment) {
            yield $environment => ['app.env', $environment];
        }
        yield 'release enabled' => ['foundation.enabled', true];
        yield 'remote' => ['database.connections.mariadb.host', 'unapproved.invalid'];
        yield 'socket' => ['database.connections.mariadb.unix_socket', '/other.sock'];
        yield 'URL' => ['database.connections.mariadb.url', 'mariadb://unapproved.invalid/other'];
        yield 'split writer' => ['database.connections.mariadb.write', ['host' => 'other']];
        yield 'split reader' => ['database.connections.mariadb.read', ['host' => 'other']];
        yield 'wrong driver' => ['database.connections.mariadb.driver', 'mysql'];
        yield 'application account' => ['database.connections.mariadb.username', 'genzpc_c1_stg_app'];
        yield 'other queue' => ['queue.connections.database.connection', 'mysql'];
        yield 'other failed jobs' => ['queue.failed.database', 'mysql'];
        yield 'other cache' => ['cache.stores.database.lock_connection', 'mysql'];
        yield 'other sessions' => ['session.connection', 'mysql'];
    }

    #[DataProvider('unsafeConfigurations')]
    public function test_unsafe_configuration_stops_before_connection(string $key, mixed $value): void
    {
        $config = $this->configuration();
        $config->set($key, $value);
        $this->expectException(RuntimeException::class);
        TestDatabaseGuard::validate($config, $config->get('database.connections.mariadb.database'), 'fixture',
            fn () => $this->fail('Opened an unsafe connection'));
    }

    public function test_explicit_approval_is_required_even_for_allowlisted_names(): void
    {
        foreach ([['', 'fixture'], ['genz_c1_test', 'fixture'], ['genzpc_c1_test', '']] as [$database, $server]) {
            try {
                TestDatabaseGuard::validate($this->configuration(), $database, $server, fn () => $this->fail('Unexpected connection'));
                $this->fail('Missing opt-in accepted');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('explicitly approved', $exception->getMessage());
            }
        }
    }

    public function test_parent_and_child_accept_both_exact_disposable_targets_after_inspecting_writer(): void
    {
        $calls = 0;
        foreach (['genzpc_c1_test' => 'genzpc_c1_test_runner', 'genz_c1_test' => 'local_runner'] as $database => $user) {
            $config = $this->configuration();
            $config->set('database.connections.mariadb.database', $database);
            $config->set('database.connections.mariadb.username', $user);
            $identity = $this->identity();
            $identity->db_name = $database;
            $identity->db_user = $user;
            foreach ([false, true] as $child) {
                TestDatabaseGuard::validate($config, $database, 'fixture', function () use (&$calls, $identity) {
                    $calls++;

                    return $identity;
                }, $child);
            }
        }
        $this->assertSame(4, $calls);
    }

    public function test_writer_identity_mismatch_is_rejected_in_parent_and_child(): void
    {
        foreach (['db_name' => 'genzpc_c1_staging', 'server_name' => 'other', 'db_user' => 'root', 'server_version' => '8.0-MySQL'] as $key => $value) {
            $identity = $this->identity();
            $identity->$key = $value;
            foreach ([false, true] as $child) {
                try {
                    TestDatabaseGuard::validate($this->configuration(), 'genzpc_c1_test', 'fixture', fn () => $identity, $child);
                    $this->fail("Accepted mismatched $key");
                } catch (RuntimeException $exception) {
                    $this->assertStringContainsString('identity mismatch', $exception->getMessage());
                }
            }
        }
    }

    public function test_sqlite_is_memory_only_and_never_a_mariadb_child_fallback(): void
    {
        $config = $this->configuration();
        $config->set('database.default', 'sqlite');
        foreach (['database.sqlite' => false, ':memory:' => true] as $database => $child) {
            $config->set('database.connections.sqlite', ['driver' => 'sqlite', 'database' => $database]);
            try {
                TestDatabaseGuard::validate($config, '', '', fn () => $this->fail('Unexpected connection'), $child);
                $this->fail('Unsafe SQLite fallback accepted');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('SQLite memory', $exception->getMessage());
            }
        }
    }
}
