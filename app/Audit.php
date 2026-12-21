<?php

namespace App;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Audit
{
    /** Only pass server-selected non-secret fields. */
    public static function record(?int $actor, string $action, string $kind, string|int $key, array $changes = []): void
    {
        $request = request();
        $correlation = $request->attributes->get('correlation') ?? (string) Str::uuid();
        $request->attributes->set('correlation', $correlation);
        DB::table('audit_events')->insert(['actor_id' => $actor, 'action' => $action, 'subject_kind' => $kind, 'subject_key' => (string) $key, 'change_set' => json_encode($changes, JSON_THROW_ON_ERROR), 'correlation' => $correlation, 'ip' => app()->runningInConsole() ? null : $request->ip(), 'created_at' => now(), 'updated_at' => now()]);
    }
}
