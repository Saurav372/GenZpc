<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUpTraits(): array
    {
        $connection = $this->app['db']->connection();
        $memory = $connection->getDriverName() === 'sqlite' && $connection->getDatabaseName() === ':memory:';
        $isolated = $connection->getDriverName() === 'mariadb' && $connection->getDatabaseName() === 'genz_c1_test'
            && in_array($connection->getConfig('host'), ['localhost', '127.0.0.1'], true);
        if (! $memory && ! $isolated) {
            throw new \RuntimeException('Tests require SQLite :memory: or a dedicated local MariaDB genz_c1_test.');
        }

        return parent::setUpTraits();
    }
}
