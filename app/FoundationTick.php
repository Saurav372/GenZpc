<?php

namespace App;

use App\Jobs\DeliverEvent;
use Illuminate\Queue\WorkerOptions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Throwable;

class FoundationTick
{
    public const Lock = 'foundation:shared:tick';

    public function __construct(private OutboxStore $outbox, private SharedDelivery $delivery, private StaffAccess $access) {}

    protected function seconds(): float
    {
        return hrtime(true) / 1e9;
    }

    /** A single bounded pass, never a daemon. Directly invoke handlers only after a fenced claim. */
    public function run(): bool
    {
        if (! ExecutionProfile::shared() || ! ExecutionProfile::valid() || app()->isDownForMaintenance()) {
            return false;
        }
        if (! app()->runningInConsole()) {
            return false;
        }
        if (app()->runningUnitTests() && defined('PHPUNIT_COMPOSER_INSTALL')) {
            return $this->boundedPass(false);
        }
        if (! ExecutionProfile::supportsWatchdog() || (config('foundation.enabled') !== true || app(ReleaseReadiness::class)->issues() !== [])) {
            return false;
        }
        // Exit on timeout without acknowledging work. Reservations and the lock expire independently.
        $previous = pcntl_async_signals(true);
        $handler = pcntl_signal_get_handler(SIGALRM);
        try {
            if (! pcntl_signal(SIGALRM, static function (): void {
                exit(124);
            })) {
                return false;
            }
            pcntl_alarm(config('foundation.tick_seconds'));

            return $this->boundedPass(true);
        } finally {
            pcntl_alarm(0);
            pcntl_signal(SIGALRM, $handler);
            pcntl_async_signals($previous);
        }
    }

    private function boundedPass(bool $watchdog): bool
    {
        $start = $this->seconds();
        $lock = Cache::lock(self::Lock, 180);
        if (! $lock->get()) {
            DB::table('foundation_ticks')->insert(['state' => 'overlap', 'started_at' => now(), 'finished_at' => now()]);

            return false;
        }
        try {
            $id = DB::table('foundation_ticks')->insertGetId(['state' => 'running', 'started_at' => now()]);
            $count = 0;
            $recovered = 0;
            $ok = false;
            try {
                DB::table('foundation_ticks')->where('state', 'running')->where('id', '<>', $id)->where('started_at', '<=', now()->subMinutes(3))->update(['state' => 'interrupted']);
                $this->delivery->recover();
                $this->cleanup($id);
                $deadline = $start + config('foundation.tick_seconds');
                $cursor = ($id - 1) % 3;
                $idle = 0;
                while ($count < config('foundation.tick_jobs') && $idle < 3 && $this->seconds() + 15 < $deadline) {
                    if ($watchdog) {
                        pcntl_alarm(15);
                    }
                    try {
                        $worked = match ($cursor++ % 3) {
                            0 => $this->delivery->nextNotice(),
                            1 => $this->event($recovered),
                            2 => $this->queued($recovered),
                        };
                    } finally {
                        if ($watchdog) {
                            pcntl_alarm(max(1, (int) ceil($deadline - $this->seconds())));
                        }
                    }
                    if ($worked) {
                        $count++;
                        $idle = 0;
                    } else {
                        $idle++;
                    }
                }
                $ok = $this->seconds() <= $deadline;

                return $ok;
            } catch (Throwable) {
                return false;
            } finally {
                DB::table('foundation_ticks')->where('id', $id)->update(['state' => $ok ? 'completed' : 'failed', 'finished_at' => now(), 'duration_ms' => (int) (1000 * ($this->seconds() - $start)), 'processed' => $count, 'recovered' => $recovered]);
            }
        } finally {
            $lock->release();
        }
    }

    private function event(int &$recovered): bool
    {
        $row = $this->outbox->claim(now(), 180);
        if (! $row) {
            return false;
        }
        if ($row->attempts > 1) {
            $recovered++;
        }
        if ($row->attempts > 5) {
            DB::transaction(function () use ($row) {
                if (DB::table('outbox_events')->where(['id' => $row->id, 'lease_token' => $row->lease_token, 'state' => 'leased'])->where('lease_until', '>', now())->update(['state' => 'failed', 'lease_token' => null, 'lease_until' => null, 'updated_at' => now()])) {
                    Audit::record(null, 'delivery.exhausted', 'outbox', $row->id);
                }
            });
        } else {
            (new DeliverEvent($row->id, $row->lease_token))->handle($this->outbox, $this->access);
        }

        return true;
    }

    private function queued(int &$recovered): bool
    {
        $job = Queue::connection('database')->pop('default');
        if (! $job) {
            return false;
        }
        if ($job->attempts() > 1) {
            $recovered++;
        }
        try {
            app('queue.worker')->process('database', $job, new WorkerOptions(backoff: 900, timeout: 15, sleep: 0, maxTries: 3));
        } catch (Throwable) {
            // The Laravel worker already released or failed this reservation.
            if (! $job->hasFailed() && ! $job->isReleased()) {
                throw new \RuntimeException('Unresolved queue reservation');
            }
        } finally {
            if ($job->hasFailed()) {
                app('queue.failer')->log('database', 'default', $job->getRawBody(), new \RuntimeException('C1 queue job failed'));
            }
        }

        return true;
    }

    private function cleanup(int $id): void
    {
        if (DB::table('foundation_ticks')->where('cleanup_at', '>', now()->subHour())->exists()) {
            return;
        }
        Models\BuildRecord::expireGuests();
        foreach (['admin_sessions', 'customer_sessions', 'verification_challenges'] as $table) {
            $ids = DB::table($table)->where('expires_at', '<=', now())->limit(500)->pluck('id');
            DB::table($table)->whereIn('id', $ids)->where('expires_at', '<=', now())->delete();
        }
        DB::table('foundation_ticks')->where('id', $id)->update(['cleanup_at' => now()]);
    }
}
