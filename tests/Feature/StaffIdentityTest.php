<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffIdentityTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_and_customer_providers_are_separate(): void
    {
        DB::table('users')->insert(['name' => 'Customer', 'email' => 'same@example.test', 'password' => Hash::make('customer-password')]);
        DB::table('admin_users')->insert(['display_name' => 'Staff', 'email' => 'same@example.test', 'password_hash' => Hash::make('staff-password'), 'status' => 'active', 'session_epoch' => 0]);

        $staffProvider = Auth::guard('staff')->getProvider();
        $customerProvider = Auth::guard('web')->getProvider();
        $lookup = ['email' => 'same@example.test'];
        $staff = $staffProvider->retrieveByCredentials($lookup);
        $customer = $customerProvider->retrieveByCredentials($lookup);
        $this->assertInstanceOf(AdminUser::class, $staff);
        $this->assertInstanceOf(User::class, $customer);
        $this->assertTrue($staffProvider->validateCredentials($staff, ['password' => 'staff-password']));
        $this->assertFalse($staffProvider->validateCredentials($staff, ['password' => 'customer-password']));
        $this->assertTrue($customerProvider->validateCredentials($customer, ['password' => 'customer-password']));
        $this->assertFalse($customerProvider->validateCredentials($customer, ['password' => 'staff-password']));
        $this->actingAs($customer, 'web');
        $this->assertGuest('staff');
        Auth::guard('web')->logout();
        $this->actingAs($staff, 'staff');
        $this->assertGuest('web');
        $staff->mfa_secret = 'test-secret';
        $staff->save();
        $this->assertNotSame('test-secret', DB::table('admin_users')->value('mfa_secret'));
        $this->assertArrayNotHasKey('mfa_secret', $staff->toArray());
        $this->assertArrayNotHasKey('password_hash', $staff->toArray());
    }
}