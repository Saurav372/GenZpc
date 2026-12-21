<?php

namespace App;

use Illuminate\Support\Facades\DB;

final class WebhookInbox implements EventConsumer
{
    /** Downstream handlers perform local transactional writes and enqueue any remote effects. */
    public function deliver(string $eventKey, string $subject, array $references): void
    {
        DB::transaction(function () use ($eventKey, $subject, $references) {
            $event = DB::table('webhook_events')->where('id', $references['webhook_id'])->lockForUpdate()->first();
            if (! $event || (string) $event->id !== $subject) {
                throw new \LogicException('Mismatched webhook reference');
            }
            if ($event->state !== 'received') {
                return;
            }
            $provider = DB::table('providers')->where('id', $event->provider_id)->first();
            $handler = config('foundation.webhooks')[$provider->code][$event->kind] ?? null;
            $query = DB::table('webhook_events')->where('id', $event->id);
            if (! $handler || ! $provider->enabled || $provider->environment !== app()->environment()) {
                $query->update(['state' => 'quarantined', 'error_code' => 'unavailable', 'updated_at' => now()]);
                Audit::record(null, 'webhook.quarantined', 'webhook', $event->id);

                return;
            }
            $consumer = app($handler);
            if (! $consumer instanceof EventConsumer) {
                throw new \LogicException('Invalid local handler');
            }
            $consumer->deliver($eventKey, $subject, decrypt($event->payload));
            $query->update(['state' => 'processed', 'processed_at' => now(), 'updated_at' => now()]);
        });
    }
}
