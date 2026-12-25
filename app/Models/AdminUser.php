<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class AdminUser extends Authenticatable implements FilamentUser, HasAvatar, HasName
{
    use TwoFactorAuthenticatable;

    protected $table = 'admin_users';

    protected $guarded = ['*'];

    protected $hidden = ['password_hash', 'mfa_secret', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected $casts = ['mfa_secret' => 'encrypted', 'mfa_at' => 'datetime', 'last_login_at' => 'datetime', 'two_factor_confirmed_at' => 'datetime'];

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin' && $this->status === 'active' && $this->hasEnabledTwoFactorAuthentication();
    }

    public function getFilamentName(): string
    {
        return $this->display_name ?: 'Staff';
    }

    public function getFilamentAvatarUrl(): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(svg('heroicon-s-user-circle')->toHtml());
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }
}
