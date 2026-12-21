<?php

namespace Tests;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Foundation\Application;
use RuntimeException;

final class TestDatabaseGuard
{
    public static function check(Application $app, bool $child = false): void
    {
        if (! $app->environment('testing') || $app->configurationIsCached() || isset($_SERVER['TEST_TOKEN'])) {
            throw new RuntimeException('Use an uncached, serial testing environment.');
        }

        self::validate(
            $app['config'],
            getenv('C1_TEST_REBUILD_DATABASE') ?: '',
            getenv('C1_TEST_SERVER_HOSTNAME') ?: '',
            fn () => $app['db']->connection()->selectOne(
                "SELECT DATABASE() AS db_name, @@hostname AS server_name, VERSION() AS server_version, SUBSTRING_INDEX(CURRENT_USER(), '@', 1) AS db_user",
                [], false
            ),
            $child
        );
    }

    /** Reject connection overrides before opening a socket. Check the writer before migrate:fresh. */
    public static function validate(Repository $config, string $approved, string $server, Closure $inspect, bool $child = false): void
    {
        $name = $config->get('database.default');
        $db = $config->get("database.connections.$name");
        if ($config->get('app.env') !== 'testing' || $config->get('foundation.enabled') !== false
            || ! in_array($name, ['sqlite', 'mariadb'], true) || ($db['driver'] ?? null) !== $name
            || ! in_array($db['url'] ?? null, [null, ''], true)
            || isset($db['read']) || isset($db['write'])) {
            throw new RuntimeException('Unsafe test environment or database configuration.');
        }

        foreach (['queue.connections.database.connection', 'queue.failed.database', 'queue.batching.database',
            'cache.stores.database.connection', 'cache.stores.database.lock_connection', 'session.connection'] as $key) {
            if (! in_array($config->get($key), [null, $name], true)) {
                throw new RuntimeException('Tests cannot use a separate database connection.');
            }
        }

        $database = $db['database'] ?? '';
        if ($name === 'sqlite' && $database === ':memory:' && ! $child) {
            return;
        }

        $user = $db['username'] ?? '';
        if ($name !== 'mariadb' || ! in_array($database, ['genz_c1_test', 'genzpc_c1_test'], true)
            || $approved !== $database || trim($server) === ''
            || ! in_array($db['host'] ?? null, ['localhost', '127.0.0.1'], true)
            || ($db['unix_socket'] ?? '') !== ''
            || trim($user) === '' || strtolower($user) === 'root'
            || ($database === 'genzpc_c1_test' && $user !== 'genzpc_c1_test_runner')) {
            throw new RuntimeException('Tests require SQLite memory or an explicitly approved disposable MariaDB target.');
        }

        $actual = $inspect();
        if (($actual->db_name ?? null) !== $database || ($actual->server_name ?? null) !== $server
            || ($actual->db_user ?? null) !== $user || stripos($actual->server_version ?? '', 'MariaDB') === false) {
            throw new RuntimeException('MariaDB test target identity mismatch.');
        }
    }
}
