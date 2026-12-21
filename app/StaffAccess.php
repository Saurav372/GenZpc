<?php

namespace App;

use App\Models\AdminUser;
use Illuminate\Support\Facades\DB;

final class StaffAccess
{
    /** Context comes from the loaded record or a restricted projection, never the request. */
    public function allows(AdminUser $user, string $action, array $context = []): bool
    {
        if (! preg_match('/^[a-z][a-z0-9_.]*$/D', $action)) {
            return false;
        }
        if (! app(StaffPermissionGrant::class)->hasGrant($user, $action)) {
            return false;
        }
        $scopes = DB::table('role_permissions as rp')->join('permissions as p', 'rp.permission_id', '=', 'p.id')->join('admin_roles as ar', 'ar.role_id', '=', 'rp.role_id')->where('ar.admin_id', $user->id)->where('p.code', $action)->pluck('rp.scope');
        foreach ($scopes as $scope) {
            if ($scope === 'all' || ($scope === 'managed' && ($context['manager_id'] ?? null) === $user->id) || (in_array($scope, ['sales', 'packing', 'billing', 'support', 'product', 'hold', 'readonly', 'business'], true) && ($context['projection'] ?? null) === $scope)) {
                return true;
            }
        }

        return false;
    }

    public function require(AdminUser $user, string $action, array $context = []): void
    {
        if (! $this->allows($user, $action, $context)) {
            Audit::record($user->id, 'permission.denied', 'permission', $action);
            abort(403);
        }
    }

    public function execute(int $actor, string $action, string $subject, array $context, \Closure $work): mixed
    {
        return DB::transaction(function () use ($actor, $action, $subject, $context, $work) {
            $staff = AdminUser::lockForUpdate()->findOrFail($actor);
            $this->require($staff, $action, $context);
            $result = $work();
            Audit::record($actor,$action,'resource',$subject);

            return $result;
        });
    }
}
