<?php

namespace Tests\Feature;

use App\CloudflareAccessVerifier;
use App\DispatchOutbox;
use App\EventConsumer;
use App\ExecutionProfile;
use App\FoundationTick;
use App\Http\Middleware\AuthenticatedSession;
use App\Models\AdminUser;
use App\OutboxStore;
use App\StaffAccess;
use App\StaffAccounts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class GovernanceTest extends TestCase
{
    use RefreshDatabase;

    private string $password;

    private AdminUser $root;

    private const Base = 'https://admin.genzpc.com/staff/';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->password = Str::random(24);
        $this->root = app(StaffAccounts::class)->create('owner@example.test', 'Owner', $this->password);
    }

    private function edge(): void
    {
        $this->app->instance(CloudflareAccessVerifier::class, new class
        {
            public function verify(string $token, string $issuer, string $audience): ?object
            {
                return $token === 'valid' ? (object) ['email' => 'owner@example.test'] : null;
            }
        });
        $this->withHeader('Cf-Access-Jwt-Assertion', 'valid');
    }

    public function test_access_pages_are_host_bound_and_staff_page_requires_edge(): void
    {
        $this->get('https://admin.genzpc.com/staff')->assertForbidden();
        $this->edge();
        $this->get('https://admin.genzpc.com/staff')->assertOk()->assertSee('Staff access')->assertSee('Stay signed in')->assertCookie('__Host-genz_staff');
        $this->get('https://genzpc.com/account')->assertOk()->assertSee('Create an account')->assertCookie('__Host-genz_customer');
        $this->get('https://genzpc.com/staff')->assertNotFound();
    }

    public function test_login_requires_origin_password_mfa_and_live_session(): void
    {
        $this->postJson(self::Base.'login')->assertForbidden();
        $this->edge();
        $body = ['password' => $this->password];
        $this->postJson(self::Base.'login', ['password' => 'invalid'])->assertUnauthorized();
        $enroll = $this->postJson(self::Base.'login', $body)->assertOk()->json();
        $this->getJson(self::Base.'session')->assertUnauthorized();
        $this->postJson(self::Base.'login', $body + ['code' => 'bad'])->assertUnauthorized();
        $otp = (new Google2FA)->getCurrentOtp($enroll['enroll']);
        $login = $this->postJson(self::Base.'login', $body + ['code' => $otp])->assertOk()->assertCookie('__Host-genz_staff');
        $this->withCredentials()->withCookie('__Host-genz_staff', $login->getCookie('__Host-genz_staff')->getValue());
        $this->getJson(self::Base.'session')->assertOk()->assertJsonStructure(['warn_at', 'expires_at']);
        $this->postJson(self::Base.'setting', ['name' => 'idle_minutes', 'value' => 9, 'version' => 0])->assertUnprocessable();
        $this->postJson(self::Base.'setting', ['name' => 'idle_minutes', 'value' => 20, 'version' => 0])->assertOk();
        $this->getJson(self::Base.'settings')->assertOk()->assertJsonPath('idle_minutes.value', 20);
        $this->postJson(self::Base.'setting', ['name' => 'idle_minutes', 'value' => 25, 'version' => 0])->assertConflict();
        $this->travel(19)->minutes();
        $this->getJson(self::Base.'session')->assertOk();
        $this->travel(2)->minutes();
        $this->getJson(self::Base.'session')->assertUnauthorized();
    }

    public function test_recovery_code_is_single_use_and_staff_host_is_isolated(): void
    {
        $this->edge();
        $body = ['password' => $this->password];
        $enroll = $this->postJson(self::Base.'login', $body)->assertOk()->json();
        $otp = (new Google2FA)->getCurrentOtp($enroll['enroll']);
        $this->postJson(self::Base.'login', $body + ['code' => $otp])->assertOk();
        $recovery = $body + ['code' => $enroll['recovery_codes'][0]];
        $res = $this->postJson(self::Base.'login', $recovery)->assertOk();
        $this->postJson(self::Base.'login', $recovery)->assertUnauthorized();
        $this->withCredentials()->withCookie('__Host-genz_staff', $res->getCookie('__Host-genz_staff')->getValue());
        $this->getJson('https://genzpc.com/account/profile')->assertUnauthorized();
        $this->postJson('https://genzpc.com/staff/login', $body)->assertNotFound();
        $this->postJson('http://admin.genzpc.com/staff/login', $body)->assertForbidden();
    }

    public function test_admin_cannot_edit_global_settings_or_grant_itself_authority(): void
    {
        $this->edge();
        $body = ['password' => $this->password];
        $enroll = $this->postJson(self::Base.'login', $body)->assertOk()->json();
        $res = $this->postJson(self::Base.'login', $body + ['code' => (new Google2FA)->getCurrentOtp($enroll['enroll'])])->assertOk();
        $this->withCredentials()->withCookie('__Host-genz_staff', $res->getCookie('__Host-genz_staff')->getValue());
        config(['foundation.execution_mode' => 'shared_cron']);
        $this->getJson(self::Base.'health')->assertOk()->assertJsonPath('status', 'critical')->assertJsonMissingPath('recipient');
        $this->assertDatabaseHas('audit_events', ['action' => 'operations.view']);
        $this->postJson(self::Base.'grant', ['role' => 'admin', 'permission' => 'settings.edit', 'enabled' => true])->assertForbidden();
        $this->postJson(self::Base.'grant', ['role' => 'admin', 'permission' => 'pricing.edit', 'enabled' => true])->assertOk();
        $this->postJson(self::Base.'grant', ['role' => 'admin', 'permission' => 'pricing.edit', 'enabled' => false])->assertOk();
        $this->seed();
        $this->assertDatabaseMissing('role_permissions', ['role_id' => DB::table('roles')->where('code', 'admin')->value('id'), 'permission_id' => DB::table('permissions')->where('code', 'pricing.edit')->value('id')]);
        DB::table('admin_roles')->where('admin_id', $this->root->id)->update(['role_id' => DB::table('roles')->where('code', 'admin')->value('id')]);
        $this->getJson(self::Base.'health')->assertForbidden();
        $this->postJson(self::Base.'setting', ['name' => 'idle_minutes', 'value' => 30, 'version' => 0])->assertForbidden();
        $this->assertDatabaseCount('setting_versions', 0);
        $this->assertDatabaseHas('audit_events', ['action' => 'permission.denied']);
    }

    public function test_six_decision_grants_and_scope_for_all_roles(): void
    {
        $actions = ['quotes.verify', 'builds.verify', 'assembly.approve', 'pickup.payment', 'pickup.handover', 'waiting.manage'];
        $expected = ['super_admin' => '111111', 'admin' => '111111', 'product_manager' => '011000', 'order_manager' => '000111', 'sales_executive' => '100000', 'inventory_manager' => '000000', 'warehouse_staff' => '000000', 'accountant' => '000000', 'customer_support' => '000000'];
        $accounts = app(StaffAccounts::class);
        $access = app(StaffAccess::class);
        // Exercise C1 enforcement without shipping later-phase actions or test routes.
        Route::domain('admin.genzpc.com')
            ->middleware(['web', AuthenticatedSession::class])
            ->post('staff/check/{action}', function (string $action) use ($access) {
                $actor = request()->user('staff');
                $access->require($actor, $action, ['manager_id' => $actor->id]);

                return response()->noContent();
            });
        $sink = new class implements EventConsumer
        {
            public array $keys = [];

            public function deliver(string $eventKey, string $subject, array $references): void
            {
                $this->keys[] = $eventKey;
            }
        };
        $this->app->instance(EventConsumer::class, $sink);
        $this->app->instance('test.scope', fn (string $subject) => ['manager_id' => (int) $subject]);
        $this->edge();
        foreach ($expected as $role => $bits) {
            $staff = $role === 'super_admin' ? $this->root : $accounts->create($role.'@example.test', $role, $this->password, $this->root);
            if ($staff !== $this->root) {
                $accounts->change($this->root, 'assign', $role, $staff->id, true);
            }
            $this->app->instance(CloudflareAccessVerifier::class, new class($staff->email)
            {
                public function __construct(private string $email) {}

                public function verify(string $token, string $issuer, string $audience): object
                {
                    return (object) ['email' => $this->email];
                }
            });
            $body = ['password' => $this->password];
            $enroll = $this->postJson(self::Base.'login', $body)->assertOk()->json();
            $session = $this->postJson(self::Base.'login', $body + ['code' => (new Google2FA)->getCurrentOtp($enroll['enroll'])])->assertOk();
            $this->withCredentials()->withCookie('__Host-genz_staff', $session->getCookie('__Host-genz_staff')->getValue());
            foreach ($actions as $i => $action) {
                $this->postJson(self::Base.'check/'.$action)->assertStatus($bits[$i] === '1' ? 204 : 403);
                config(['foundation.consumers' => ['test' => ['class' => EventConsumer::class, 'permission' => $action, 'scope' => 'test.scope']]]);
                $key = $role.':'.$action;
                DB::transaction(fn () => app(OutboxStore::class)->enqueue($key, 'test', (string) $staff->id, ['actor_id' => $staff->id], now()));
                if (ExecutionProfile::shared()) {
                    $this->assertTrue(app(FoundationTick::class)->run());
                } else {
                    app(DispatchOutbox::class)->run();
                }
                $this->assertSame($bits[$i] === '1', in_array($key, $sink->keys, true), $key);
                if ($bits[$i] === '1') {
                    $this->assertDatabaseHas('audit_events', ['actor_id' => $staff->id, 'action' => $action]);
                }
                $this->assertSame($bits[$i] === '1', $access->allows($staff, $action, ['manager_id' => $staff->id]), $role.' '.$action);
            }
            $this->travel(65)->seconds();
            if ($role === 'order_manager') {
                $this->assertFalse($access->allows($staff, 'pickup.payment', ['manager_id' => $this->root->id]));
            }
        }
        $this->seed();
        $this->assertDatabaseCount('roles', 9);
    }

    public function test_admin_requires_explicit_delegation_and_cannot_self_assign(): void
    {
        $accounts = app(StaffAccounts::class);
        $admin = $accounts->create('admin@example.test', 'Admin', $this->password, $this->root);
        $target = $accounts->create('sales@example.test', 'Sales', $this->password, $this->root);
        $accounts->change($this->root, 'assign', 'admin', $admin->id, true);
        foreach ([$admin, $target] as $user) {
            try {
                $accounts->change($admin, 'assign', 'sales_executive', $user->id, true);
                $this->fail('unauthorized grant');
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        }
        $accounts->change($this->root, 'delegate', 'sales_executive', $admin->id, true);
        $accounts->change($admin, 'assign', 'sales_executive', $target->id, true);
        $this->assertTrue(app(StaffAccess::class)->allows($target, 'quotes.verify'));
        $this->assertDatabaseHas('audit_events', ['actor_id' => $admin->id, 'action' => 'staff.assign']);
    }
}
