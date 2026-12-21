<?php

namespace App;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;

class OutboxStore
{
    // Enqueue in the business transaction; payloads must contain references, not secrets.
    public function enqueue(string $eventKey, string $kind, string $subjectKey, array $payload, CarbonInterface $availableAt): int
    {
        if (DB::transactionLevel() < 1) {
            throw new LogicException('Outbox enqueue requires a transaction');
        }
        if ($eventKey === '' || $kind === '' || $subjectKey === '' || strlen($eventKey) > 191 || strlen($kind) > 128 || strlen($subjectKey) > 255) {
            throw new InvalidArgumentException('Invalid outbox identity');
        }

        return DB::table('outbox_events')->insertGetId(['event_key' => $eventKey, 'kind' => $kind, 'subject_key' => $subjectKey, 'payload' => json_encode($payload, JSON_THROW_ON_ERROR), 'state' => 'pending', 'available_at' => $availableAt, 'attempts' => 0, 'created_at' => now(), 'updated_at' => now()]);
    }

    // Claims are at-least-once. Consumers must deduplicate with event_key.
    public function claim(CarbonInterface $at, int $leaseSeconds): ?object
    {
        if ($leaseSeconds < 1) {
            throw new InvalidArgumentException('Lease must be positive');
        }
        $eligible = fn ($q) => $q->where(fn ($q) => $q->where('state', 'pending')->where('available_at', '<=', $at))->orWhere(fn ($q) => $q->where('state', 'leased')->where('lease_until', '<=', $at));
        $id = DB::table('outbox_events')->where($eligible)->orderBy('id')->value('id');
        if ($id === null) {
            return null;
        }
        $token = (string) Str::uuid();
        $changed = DB::table('outbox_events')->where('id', $id)->where($eligible)->update(['state' => 'leased', 'lease_token' => $token, 'lease_until' => $at->copy()->addSeconds($leaseSeconds), 'attempts' => DB::raw('attempts + 1'), 'updated_at' => $at]);

        return $changed === 1 ? DB::table('outbox_events')->where('id', $id)->where('lease_token', $token)->first() : null;
    }

    // Completion is fenced by token and live lease; delivery itself must be idempotent.
    public function acknowledge(int $id, string $token, CarbonInterface $at): bool
    {
        return DB::table('outbox_events')->where('id', $id)->where('state', 'leased')->where('lease_token', $token)->where('lease_until', '>', $at)->update(['state' => 'sent', 'sent_at' => $at, 'lease_token' => null, 'lease_until' => null, 'updated_at' => $at]) === 1;
    }

    public function retry(int $id, string $token, CarbonInterface $at, CarbonInterface $retryAt): bool
    {
        if ($retryAt->lessThan($at)) {
            throw new InvalidArgumentException('Retry time must not be in the past');
        }

        return DB::table('outbox_events')->where('id', $id)->where('state', 'leased')->where('lease_token', $token)->where('lease_until', '>', $at)->update(['state' => 'pending', 'available_at' => $retryAt, 'lease_token' => null, 'lease_until' => null, 'updated_at' => $at]) === 1;
    }
}
