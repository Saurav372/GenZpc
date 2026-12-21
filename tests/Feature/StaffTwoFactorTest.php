<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class StaffTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_two_factor_enrollment_is_confirmed_and_routes_are_disabled(): void
    {
        $staff = AdminUser::forceCreate(['display_name' => 'Staff', 'email' => 'staff@example.test', 'password_hash' => bcrypt('password'), 'status' => 'active', 'session_epoch' => 0]);
        app(EnableTwoFactorAuthentication::class)($staff);
        $staff->refresh();
        $secret = decrypt($staff->two_factor_secret);
        $this->assertNotSame($secret, $staff->two_factor_secret);
        $this->assertCount(8, $staff->recoveryCodes());
        $this->assertArrayNotHasKey('two_factor_secret', $staff->toArray());
        $this->assertArrayNotHasKey('two_factor_recovery_codes', $staff->toArray());
        $this->assertFalse($staff->hasEnabledTwoFactorAuthentication());
        try {
            app(ConfirmTwoFactorAuthentication::class)($staff, 'invalid');
            $this->fail('Invalid code accepted');
        } catch (ValidationException $e) {
            $this->assertNull($staff->fresh()->two_factor_confirmed_at);
        }
        $code = (new Google2FA)->getCurrentOtp($secret);
        app(ConfirmTwoFactorAuthentication::class)($staff, $code);
        $this->assertTrue($staff->fresh()->hasEnabledTwoFactorAuthentication());
        $this->postJson('/login')->assertNotFound();
    }
}
