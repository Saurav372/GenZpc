<?php

namespace App;

use App\Models\AdminUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class StaffAccounts
{
    public function create(string $email, string $name, string $password, ?AdminUser $actor = null): AdminUser
    {
        return DB::transaction(function () use ($email, $name, $password, $actor) {
            $root = DB::table('roles')->where('code', 'super_admin')->where('system_role', true)->lockForUpdate()->first();
            abort_unless($root && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 120 && strlen($password) >= 14 && strlen($password) <= 72, 422);
            if (! $actor) {
                abort_if(! app()->runningInConsole() || app()->bound('request') && request()->route() !== null || DB::table('admin_users')->exists(), 403);
            } else {
                app(StaffAccess::class)->require($actor, 'staff.create');
            }
            $user = AdminUser::forceCreate(['email' => strtolower($email), 'display_name' => $name, 'password_hash' => Hash::make($password), 'session_epoch' => 0, 'status' => 'active']);
            if (! $actor) {
                DB::table('admin_roles')->insert(['role_id' => $root->id, 'admin_id' => $user->id, 'assigned_by' => $user->id, 'assigned_at' => now()]);
            }
            Audit::record($actor?->id ?? $user->id, $actor ? 'staff.created' : 'staff.bootstrap', 'admin', $user->id);

            return $user;
        });
    }

    public function change(AdminUser $actor, string $operation, string $roleCode, int $target, bool $enable): void
    {
        DB::transaction(function () use ($actor, $operation, $roleCode, $target, $enable) {
            DB::table('roles')->where('code', 'super_admin')->lockForUpdate()->first();
            abort_unless(in_array($operation, ['assign', 'delegate', 'status', 'reset-mfa'], true), 422);
            $access = app(StaffAccess::class);
            $access->require($actor, $operation === 'assign' ? 'staff.assign' : 'roles.manage');
            $role = DB::table('roles')->where('code', $roleCode)->lockForUpdate()->first();
            abort_unless($role && $actor->id !== $target, 403);
            $user = AdminUser::lockForUpdate()->findOrFail($target);
            $keys = ['role_id' => $role->id, 'admin_id' => $target];
            $sa = $access->allows($actor, 'roles.manage');
            if (! $sa || $operation === 'delegate') {
                abort_if(in_array($roleCode, ['super_admin', 'admin'], true) || DB::table('admin_roles')->join('roles', 'roles.id', '=', 'admin_roles.role_id')->where('admin_id', $target)->whereIn('code', $operation === 'delegate' ? ['super_admin'] : ['super_admin', 'admin'])->exists(), 403);
                if (! $sa) {
                    abort_unless(DB::table('delegable_roles')->where(['admin_id' => $actor->id, 'role_id' => $role->id])->exists(), 403);
                }
            }
            if ($operation === 'reset-mfa') {
                $user->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null, 'two_factor_recovery_codes' => null, 'mfa_at' => null])->save();
            } elseif ($operation === 'status') {
                $user->forceFill(['status' => $enable ? 'active' : 'disabled'])->save();
            } else {
                $delegate = $operation === 'delegate';
                $table = $delegate ? 'delegable_roles' : 'admin_roles';
                if ($enable) {
                    DB::table($table)->updateOrInsert($keys, $delegate ? ['granted_by' => $actor->id] : ['assigned_by' => $actor->id, 'assigned_at' => now()]);
                } else {
                    DB::table($table)->where($keys)->delete();
                }
            }
            $user->increment('session_epoch');
            Audit::record($actor->id,'staff.'.$operation,'admin',$target,['role' => $roleCode, 'enabled' => $enable]);
        }, 3);
    }
}
