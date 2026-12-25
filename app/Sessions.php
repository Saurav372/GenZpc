<?php

namespace App;

use App\Models\AdminUser;
use App\Models\BuildRecord;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Sessions
{
    public function minutes(bool $staff): int
    {
        return $staff ? (int) (app(SettingVersionStore::class)->effective('global', 'idle_minutes', now())['value'] ?? 30) : (int) config('session.lifetime');
    }

    public function start(Request $r, AdminUser|User $user): void
    {
        $staff = $user instanceof AdminUser;
        if (! $staff && $r->cookie('__Host-shop')) {
            BuildRecord::mergeGuest($r->cookie('__Host-shop'), $user->id);
            Cookie::queue('__Host-shop', '', -1, '/', null, true, true, false, 'lax');
        }
        $r->session()->invalidate();
        Auth::guard($staff ? 'staff' : 'web')->login($user);
        $r->session()->regenerateToken();
        $token = Str::random(64);
        $r->session()->put('proof', $token);
        $type = $staff ? 'admin' : 'customer';
        DB::table($type.'_sessions')->insert([$type.'_id' => $user->id, 'token_digest' => hash('sha256', $token), 'epoch' => $user->session_epoch ?? 0, 'last_activity_at' => now(), 'mfa_at' => $staff ? now() : null, 'expires_at' => now()->addMinutes($this->minutes($staff)), 'created_at' => now(), 'updated_at' => now()]);
        $user->forceFill(['last_login_at' => now()])->save();
        Audit::record($staff ? $user->id : null, $type.'.login', $type, $user->id);
    }

    public function end(Request $r): array
    {
        $staff = $r->getHost() === config('foundation.staff');
        $type = $staff ? 'admin' : 'customer';
        $guard = Auth::guard($staff ? 'staff' : 'web');
        DB::table($type.'_sessions')->where('token_digest', hash('sha256', (string) $r->session()->get('proof')))->update(['revoked_at' => now()]);
        Audit::record($staff ? $guard->id() : null, $type.'.logout', $type, $guard->id());
        $guard->logoutCurrentDevice();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return ['signed_out' => true];
    }
}
