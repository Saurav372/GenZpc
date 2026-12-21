<?php

namespace App\Http\Controllers;

use App\Audit;
use App\Models\AdminUser;
use App\Sessions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

class StaffController extends Controller
{
    public function login(Request $r, Sessions $sessions, TwoFactorAuthenticationProvider $totp): array
    {
        $data = $r->validate(['password' => 'required|string|max:72', 'code' => 'nullable|string|max:100']);
        $result = DB::transaction(function () use ($r, $sessions, $totp, $data) {
            $user = AdminUser::where('email', $r->attributes->get('edge'))->lockForUpdate()->first();
            if (! $user || $user->status !== 'active' || ! Hash::check($data['password'], $user->password_hash)) {
                return null;
            }
            if (! $user->hasEnabledTwoFactorAuthentication() && empty($data['code'])) {
                app(EnableTwoFactorAuthentication::class)($user, true);
                Audit::record($user->id, 'mfa.enrolling', 'admin', $user->id);

                return ['enroll' => decrypt($user->two_factor_secret), 'recovery_codes' => $user->recoveryCodes()];
            }
            $code = $data['code'] ?? '';
            if (! $user->two_factor_secret || ! $code) {
                return null;
            }
            if (preg_match('/^[0-9]{6}$/D', $code) && $totp->verify(decrypt($user->two_factor_secret), $code)) {
                if (! $user->two_factor_confirmed_at) {
                    Audit::record($user->id, 'mfa.confirmed', 'admin', $user->id);
                    $user->two_factor_confirmed_at = now();
                }
            } elseif ($user->hasEnabledTwoFactorAuthentication() && in_array($code, $user->recoveryCodes(), true)) {
                $user->replaceRecoveryCode($code);
                Audit::record($user->id, 'mfa.recovered', 'admin', $user->id);
            } else {
                return null;
            }
            $user->mfa_at = now();
            $sessions->start($r, $user);

            return ['authenticated' => true, 'csrf' => csrf_token()];
        });
        if (! $result) {
            Audit::record(null, 'staff.denied', 'admin', 'unknown');
            abort(401);
        }

        return $result;
    }

    public function status(Request $r): array
    {
        return ['expires_at' => $r->attributes->get('expires_at'), 'warn_at' => $r->attributes->get('warn_at')];
    }
}
