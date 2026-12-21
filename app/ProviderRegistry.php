<?php

namespace App;

use App\Models\AdminUser;
use Illuminate\Support\Facades\DB;

class ProviderRegistry
{
    public function configure(AdminUser $actor, string $code, bool $enabled, int $expected): int
    {
        app(StaffAccess::class)->require($actor, 'providers.manage');
        $definition = config('foundation.providers')[$code] ?? null;
        abort_unless($definition && preg_match('/^[a-z0-9_-]{1,64}$/D', $code) && preg_match('/^[A-Z0-9_]+$/D', $definition['secret_ref']), 422);

        return DB::transaction(function () use ($actor, $code, $enabled, $expected, $definition) {
            $key = ['environment' => app()->environment(), 'code' => $code, 'kind' => $definition['kind']];
            $row = DB::table('providers')->where($key)->lockForUpdate()->first();
            abort_unless(($row->version ?? 0) === $expected, 409);
            DB::table('providers')->updateOrInsert($key, ['enabled' => $enabled, 'version' => $expected + 1, 'public_config' => '{}', 'secret_ref' => $definition['secret_ref'], 'created_at' => $row->created_at ?? now(), 'updated_at' => now()]);
            Audit::record($actor->id, 'provider.changed', 'provider', $code, ['enabled' => $enabled, 'version' => $expected + 1]);

            return $expected + 1;
        });
    }

    public function resolve(string $code): array
    {
        $definition = config('foundation.providers')[$code] ?? null;
        abort_unless(isset($definition['verifier']), 404);
        $provider = DB::table('providers')->where(['environment' => app()->environment(), 'code' => $code, 'kind' => $definition['kind'], 'enabled' => true, 'secret_ref' => $definition['secret_ref']])->first();
        abort_unless($provider, 404);
        $adapter = app($definition['verifier']);
        abort_unless($adapter instanceof WebhookVerifier, 503);

        return [$provider, $adapter];
    }
}
