<?php

namespace App\Jobs;

use App\Audit;
use App\EventConsumer;
use App\OutboxStore;
use App\StaffAccess;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class DeliverEvent implements ShouldQueue
{
    public int $tries = 3;

    public int $timeout = 45;

    public function __construct(public int $id, private string $token) {}

    public function handle(OutboxStore $store, StaffAccess $access): void
    {
        $lease = DB::table('outbox_events')->where(['id' => $this->id, 'state' => 'leased', 'lease_token' => $this->token])->where('lease_until', '>', now());
        $row = $lease->first();
        if (! $row) {
            return;
        }
        $refs = json_decode($row->payload, true, 512, JSON_THROW_ON_ERROR);
        try {
            $definition = config('foundation.consumers')[$row->kind] ?? null;
            if (! $definition) {
                throw new \RuntimeException('Missing consumer');
            }
            $consumer = app($definition['class']);
            if (! $consumer instanceof EventConsumer) {
                throw new \RuntimeException('Invalid consumer');
            }
            $deliver = fn () => $consumer->deliver($row->event_key, $row->subject_key, $refs);
            if (isset($definition['permission'])) {
                $context = isset($definition['scope']) ? app($definition['scope'])($row->subject_key) : [];
                $access->execute((int) ($refs['actor_id'] ?? 0), $definition['permission'], $row->subject_key, $context, $deliver);
            } else {
                $deliver();
            }
            $store->acknowledge($this->id, $this->token, now());
        } catch (\Throwable $e) {
            $denied = $e instanceof HttpExceptionInterface && in_array($e->getStatusCode(), [403, 404], true);
            if ($denied || $row->attempts >= 5 || ! isset($definition)) {
                DB::transaction(function () use ($lease, $denied) {
                    if ($lease->update(['state' => 'failed', 'lease_until' => null, 'lease_token' => null, 'updated_at' => now()])) {
                        Audit::record(null, $denied ? 'delivery.denied' : 'delivery.failed', 'outbox', $this->id);
                    }
                });

                return;
            }
            $store->retry($this->id, $this->token, now(), now()->addSeconds(30 * 2 ** $row->attempts));
        }
    }
}
