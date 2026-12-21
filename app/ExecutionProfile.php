<?php

namespace App;

final class ExecutionProfile
{
    public static function shared(): bool
    {
        return config('foundation.execution_mode') === 'shared_cron';
    }

    public static function valid(): bool
    {
        if (! self::shared()) {
            return config('foundation.execution_mode') === 'worker';
        }
        $seconds = config('foundation.tick_seconds');
        $jobs = config('foundation.tick_jobs');

        return config('foundation.cron_minutes') === 15 && is_int($seconds) && $seconds >= 16 && $seconds <= 45 && is_int($jobs) && $jobs >= 1 && $jobs <= 50
        && config('foundation.bounded_worker') === false && config('queue.connections.database.retry_after') === 90
        && config('queue.connections.database.connection') === null && config('queue.connections.database.table') === 'jobs'
        && config('queue.connections.database.queue') === 'default'
        && config('queue.failed.driver') === 'database-uuids'
        && config('queue.failed.database') === config('database.default')
        && config('queue.failed.table') === 'failed_jobs';
    }

    public static function supportsWatchdog(): bool
    {
        return PHP_SAPI === 'cli' && defined('SIGALRM') && function_exists('pcntl_signal_get_handler')
        && function_exists('pcntl_signal') && function_exists('pcntl_async_signals') && function_exists('pcntl_alarm');
    }

    public static function retryMinutes(int $attempt): int
    {
        return [1 => 15, 2 => 30, 3 => 60, 4 => 120][$attempt] ?? 120;
    }
}
