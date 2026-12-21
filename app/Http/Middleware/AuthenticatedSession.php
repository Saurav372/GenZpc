<?php

namespace App\Http\Middleware;

use App\Sessions;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AuthenticatedSession
{
    public function handle(Request $r, Closure $next, string $mode = 'required'): Response
    {
        if ($mode === 'challenge' && ! in_array($r->input('purpose'), ['link_mobile', 'backup'], true)) {
            return $next($r);
        }
        $staff = $r->getHost() === config('foundation.staff');
        $type = $staff ? 'admin' : 'customer';
        $user = Auth::guard($staff ? 'staff' : 'web')->user()?->fresh();
        abort_unless($user && $user->status === 'active', 401);
        Auth::guard($staff ? 'staff' : 'web')->setUser($user);
        if ($staff) {
            abort_unless($user->hasEnabledTwoFactorAuthentication() && $r->attributes->get('edge') === strtolower($user->email), 403);
        }
        $minutes = app(Sessions::class)->minutes($staff);
        $q = DB::table($type.'_sessions')->where($type.'_id', $user->id)->where('token_digest', hash('sha256', (string) $r->session()->get('proof')))->where('epoch', $user->session_epoch)->whereNull('revoked_at')->where('expires_at', '>', now())->where('last_activity_at', '>', now()->subMinutes($minutes));
        if ($staff) {
            $q->whereNotNull('mfa_at');
        }
        $session = $q->first();
        abort_unless($session, 401);
        $expiry = Carbon::parse($session->last_activity_at)->addMinutes($minutes)->min(Carbon::parse($session->expires_at));
        if (! $r->isMethodSafe()) {
            $expiry = now()->addMinutes($minutes);
            $q->update(['last_activity_at' => now(), 'expires_at' => $expiry, 'updated_at' => now()]);
        }
        $r->attributes->set('expires_at', $expiry->toIso8601String());
        $r->attributes->set('warn_at', $expiry->copy()->subMinutes(2)->toIso8601String());
        $r->attributes->set('mfa_at', $session->mfa_at);

        return $next($r);
    }
}
