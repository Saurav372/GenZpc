<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\SettingVersionStore;
use App\StaffPermissionGrant;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StaffGovernanceSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_governance_tables_exist(): void
    {
        foreach (['admin_users', 'roles', 'permissions', 'role_permissions', 'admin_roles', 'delegable_roles'] as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
    }

    public function test_duplicate_role_permission_is_rejected(): void
    {
        $role = DB::table('roles')->insertGetId(['code' => 'test', 'name' => 'Test', 'system_role' => false]);
        $permission = DB::table('permissions')->insertGetId(['code' => 'test.read', 'description' => 'Test', 'sa_only' => false]);
        $grant = ['role_id' => $role, 'permission_id' => $permission];
        DB::table('role_permissions')->insert($grant);
        $this->expectException(QueryException::class);
        DB::table('role_permissions')->insert($grant);
    }

    public function test_role_permission_requires_existing_role(): void
    {
        $permission = DB::table('permissions')->insertGetId(['code' => 'test.read', 'description' => 'Test', 'sa_only' => false]);
        $this->expectException(QueryException::class);
        DB::table('role_permissions')->insert(['role_id' => 999999, 'permission_id' => $permission]);
    }

    public function test_grants_fail_closed_and_reflect_revocation(): void
    {
        $id = DB::table('admin_users')->insertGetId(['email' => 'staff@example.test', 'password_hash' => 'hash', 'display_name' => 'Staff', 'status' => 'active', 'session_epoch' => 0]);
        $staff = AdminUser::findOrFail($id);
        $check = new StaffPermissionGrant;
        $this->assertFalse($check->hasGrant($staff, 'orders.read'));
        $role = DB::table('roles')->insertGetId(['code' => 'manager', 'name' => 'Manager', 'system_role' => true]);
        $permission = DB::table('permissions')->insertGetId(['code' => 'orders.read', 'description' => 'Read orders', 'sa_only' => false]);
        DB::table('admin_roles')->insert(['admin_id' => $id, 'role_id' => $role, 'assigned_by' => $id, 'assigned_at' => now()]);
        DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        $this->assertTrue($check->hasGrant($staff, 'orders.read'));
        $this->assertFalse($check->hasGrant($staff, 'orders.write'));
        $restricted = DB::table('permissions')->insertGetId(['code' => 'settings.edit', 'description' => 'Edit settings', 'sa_only' => true]);
        DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $restricted]);
        $this->assertFalse($check->hasGrant($staff, 'settings.edit'));
        DB::table('roles')->where('id', $role)->update(['code' => 'super_admin', 'system_role' => false]);
        $this->assertFalse($check->hasGrant($staff, 'settings.edit'));
        DB::table('roles')->where('id', $role)->update(['system_role' => true]);
        $this->assertTrue($check->hasGrant($staff, 'settings.edit'));
        DB::table('admin_users')->where('id', $id)->update(['status' => 'disabled']);
        $this->assertFalse($check->hasGrant($staff, 'orders.read'));
        DB::table('admin_users')->where('id', $id)->update(['status' => 'active']);
        DB::table('role_permissions')->where('role_id', $role)->where('permission_id', $permission)->delete();
        $this->assertFalse($check->hasGrant($staff, 'orders.read'));
    }

    public function test_audit_and_setting_versions_are_append_only(): void
    {
        $admin = DB::table('admin_users')->insertGetId(['email' => 'audit@example.test', 'password_hash' => 'hash', 'display_name' => 'Audit', 'status' => 'active', 'session_epoch' => 0]);
        $audit = DB::table('audit_events')->insertGetId(['subject_kind' => 'setting', 'subject_key' => 'theme', 'action' => 'create', 'change_set' => '{}']);
        $setting = DB::table('setting_versions')->insertGetId(['scope' => 'global', 'name' => 'theme', 'version' => 1, 'value' => '"dark"', 'changed_by' => $admin, 'effective_at' => now()]);
        foreach (['audit_events' => $audit, 'setting_versions' => $setting] as $table => $id) {
            try {
                DB::table($table)->where('id', $id)->update(['created_at' => now()]);
                $this->fail("$table allowed an update");
            } catch (QueryException $e) {
                $this->assertStringContainsString('append-only', $e->getMessage());
            }
            try {
                DB::table($table)->where('id', $id)->delete();
                $this->fail("$table allowed a delete");
            } catch (QueryException $e) {
                $this->assertStringContainsString('append-only', $e->getMessage());
            }
            $this->assertDatabaseHas($table, ['id' => $id]);
        }
    }

    public function test_setting_versions_are_audited_and_effective_by_version(): void
    {
        $admin = DB::table('admin_users')->insertGetId(['email' => 'settings@example.test', 'password_hash' => 'hash', 'display_name' => 'Settings', 'status' => 'active', 'session_epoch' => 0]);
        $store = new SettingVersionStore;
        $at = now();
        $this->assertNull($store->effective('global', 'theme', $at));
        $this->assertSame(1, $store->append($admin, 'global', 'theme', 0, 'old', $at->copy()->subHour()));
        $this->assertSame(2, $store->append($admin, 'global', 'theme', 1, 'later', $at->copy()->addHour()));
        $this->assertSame('old', $store->effective('global', 'theme', $at)['value']);
        $this->assertSame('later', $store->effective('global', 'theme', $at->copy()->addHours(2))['value']);
        $this->assertSame(3, $store->append($admin, 'global', 'theme', 2, 'override', $at->copy()->subHours(2), 'correction'));
        $this->assertSame('override', $store->effective('global', 'theme', $at)['value']);
        $this->assertSame('override', $store->effective('global', 'theme', $at->copy()->addHours(2))['value']);
        $change = json_decode(DB::table('audit_events')->orderByDesc('id')->value('change_set'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('later', $change['before']);
        $this->assertSame('override', $change['after']);
        $this->assertSame('correction', DB::table('audit_events')->orderByDesc('id')->value('reason'));
        try {
            $store->append($admin, 'global', 'theme', 1, 'stale', $at);
            $this->fail('Stale version accepted');
        } catch (\LogicException $e) {
            $this->assertSame('Setting version conflict', $e->getMessage());
        }
        $this->assertSame(3, DB::table('setting_versions')->count());
        $this->assertSame(3, DB::table('audit_events')->count());
    }

    public function test_setting_append_rolls_back_if_audit_fails(): void
    {

        $admin = DB::table('admin_users')->insertGetId(['email' => 'rollback@example.test', 'password_hash' => 'hash', 'display_name' => 'Rollback', 'status' => 'active', 'session_epoch' => 0]);
        DB::listen(function (QueryExecuted $event): void {
            if (str_starts_with($event->sql, 'insert into') && str_contains($event->sql, 'audit_events')) {
                throw new \RuntimeException('injected');
            }
        });
        try {
            (new SettingVersionStore)->append($admin, 'global', 'theme', 0, 'dark', now());
            $this->fail('Audit failure was ignored');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('injected', $e->getMessage());
        }
        $this->assertSame(0, DB::table('setting_versions')->count());
        $this->assertSame(0, DB::table('audit_events')->count());
    }
}
