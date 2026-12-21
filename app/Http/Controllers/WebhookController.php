<?php

namespace App\Http\Controllers;

use App\Audit;
use App\OutboxStore;
use App\ProviderRegistry;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WebhookController extends Controller
{
    public function __invoke(Request $r, string $code, ProviderRegistry $registry, OutboxStore $outbox): JsonResponse
    {
        abort_if(strlen($r->getContent()) > 1048576, 413);
        [$provider,$verifier] = $registry->resolve($code);
        try {
            $event = $verifier->verify($provider, $r->getContent(), $r->headers->all());
        } catch (\Throwable) {
            $event = null;
        }
        if (! $event || abs(now()->timestamp - $event->signedAt()->getTimestamp()) > 300 || $event->externalKey() === '' || ! preg_match('/^[a-z0-9_.-]{1,64}$/D', $event->kind())) {
            Audit::record(null, 'webhook.invalid', 'provider', $provider->id);

            return response()->json(['error' => 'invalid_event'], 401);
        }
        $key = ['provider_id' => $provider->id, 'external_key' => hash('sha256', $event->externalKey())];
        try {
            DB::transaction(function () use ($key, $event, $outbox) {
                $id = DB::table('webhook_events')->insertGetId($key + ['kind' => $event->kind(), 'payload' => encrypt($event->sanitizedPayload()), 'verified_at' => now(), 'received_at' => now(), 'created_at' => now(), 'updated_at' => now(), 'state' => 'received']);
                $outbox->enqueue('webhook:'.$id, 'webhook.received', (string) $id, ['webhook_id' => $id], now());
            });
        } catch (UniqueConstraintViolationException $e) {
            if (! DB::table('webhook_events')->where($key)->exists()) {
                throw $e;
            }
        }

        return response()->json(['accepted' => true],202);
    }
}
