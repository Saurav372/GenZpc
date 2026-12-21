<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class AdminUser extends Authenticatable
{
    use TwoFactorAuthenticatable;

    protected $table = 'admin_users';

    protected $guarded = ['*'];

    protected $hidden = ['password_hash', 'mfa_secret', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected $casts = ['mfa_secret' => 'encrypted', 'mfa_at' => 'datetime', 'last_login_at' => 'datetime', 'two_factor_confirmed_at' => 'datetime'];

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }
}
