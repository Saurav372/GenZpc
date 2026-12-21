<?php

namespace App;

use App\Models\AdminUser;
use Illuminate\Support\Facades\DB;

// Grant lookup only; callers must also enforce authentication, MFA, scope and invariants.
final class StaffPermissionGrant
{
    public function hasGrant(AdminUser $staff, string $code): bool
    {
        return DB::table('admin_users')
        ->join('admin_roles', 'admin_roles.admin_id', '=', 'admin_users.id')
        ->join('roles', 'roles.id', '=', 'admin_roles.role_id')
        ->join('role_permissions', 'role_permissions.role_id', '=', 'roles.id')
        ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
        ->where('admin_users.id', $staff->getKey())
        ->where('admin_users.status', 'active')
        ->where('permissions.code', $code)
        ->where(fn ($q) => $q->where('permissions.sa_only', false)->orWhere(fn ($q) => $q->where('roles.code', 'super_admin')->where('roles.system_role', true)))
        ->exists();
    }
}