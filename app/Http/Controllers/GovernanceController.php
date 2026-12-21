<?php

namespace App\Http\Controllers;

use App\Audit;
use App\ExecutionProfile;
use App\FoundationHealth;
use App\ProviderRegistry;
use App\SettingVersionStore;
use App\StaffAccess;
use App\StaffAccounts;
use App\StaffMatrix;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class GovernanceController extends Controller
{
    public function __construct(private StaffAccess $access) {}

    private function authorizeAction(Request $r, string $action): int
    {
        $user = $r->user('staff');
        $this->access->require($user, $action);
        abort_if(Carbon::parse($r->attributes->get('mfa_at'))->lt(now()->subMinutes(10)), 403);

        return $user->id;
    }

    public function create(Request $r, StaffAccounts $accounts): array
    {
        $this->authorizeAction($r, 'staff.create');
        $data = $r->validate(['email' => 'required|email|max:120|unique:admin_users', 'name' => 'required|string|max:120', 'password' => 'required|string|min:14|max:72']);

        return ['id' => $accounts->create($data['email'], $data['name'], $data['password'], $r->user('staff'))->id];
    }

    public function change(Request $r, StaffAccounts $accounts): array
    {
        $data = $r->validate(['operation' => 'required|in:assign,delegate,status,reset-mfa', 'role' => 'required|string', 'target' => 'required|integer', 'enabled' => 'required|boolean']);
        $this->authorizeAction($r, $data['operation'] === 'assign' ? 'staff.assign' : 'roles.manage');
        $accounts->change($r->user('staff'), $data['operation'], $data['role'], $data['target'], $r->boolean('enabled'));

        return ['updated' => true];
    }

    public function grant(Request $r): array
    {
        $actor = $this->authorizeAction($r, 'permissions.manage');
        $data = $r->validate(['role' => 'required|string', 'permission' => 'required|string', 'enabled' => 'required|boolean']);

        return DB::transaction(function () use ($actor, $data, $r) {
            $role = DB::table('roles')->where('code', $data['role'])->lockForUpdate()->first();
            $permission = DB::table('permissions')->where('code', $data['permission'])->first();
            abort_unless($role && $permission && ! $permission->sa_only && $role->code !== 'super_admin', 403);
            $keys = ['permission_id' => $permission->id, 'role_id' => $role->id];
            $scope = StaffMatrix::scope($role->code, $permission->code);
            abort_unless($scope, 403);
            if ($r->boolean('enabled')) {
                DB::table('role_permissions')->updateOrInsert($keys, ['scope' => $scope]);
            } else {
                DB::table('role_permissions')->where($keys)->delete();
            }
            DB::table('admin_users')->whereIn('id', DB::table('admin_roles')->select('admin_id')->where('role_id', $role->id))->increment('session_epoch');
            Audit::record($actor, 'permission.changed', 'role', $role->id, ['permission' => $permission->code, 'enabled' => $r->boolean('enabled')]);

            return ['updated' => true];
        });
    }

    public function settings(Request $r, SettingVersionStore $settings): array
    {
        $this->authorizeAction($r, 'settings.edit');
        $result = [];
        foreach (['idle_minutes' => 30, 'stock_threshold' => null, 'display_threshold' => null] as $key => $default) {
            $result[$key] = $settings->effective('global', $key, now()) ?? ['version' => 0, 'value' => $default];
        }

        return $result;
    }

    public function setting(Request $r, SettingVersionStore $settings): array
    {
        $actor = $this->authorizeAction($r, 'settings.edit');
        $data = $r->validate(['name' => 'required|in:idle_minutes,stock_threshold,display_threshold', 'value' => 'required|integer|min:0|max:1000000', 'version' => 'required|integer|min:0']);
        $value = (int) $data['value'];
        abort_if($data['name'] === 'idle_minutes' && ($value < 10 || $value > 60), 422);
        try {
            return ['version' => $settings->append($actor, 'global', $data['name'], (int) $data['version'], $value, now())];
        } catch (\LogicException) {
            abort(409);
        }
    }

    public function provider(Request $r, ProviderRegistry $registry): array
    {
        $this->authorizeAction($r, 'providers.manage');
        $data = $r->validate(['code' => 'required|string', 'enabled' => 'required|boolean', 'version' => 'required|integer|min:0']);

        return ['version' => $registry->configure($r->user('staff'), $data['code'], $r->boolean('enabled'), (int) $data['version'])];
    }

    public function health(Request $r, FoundationHealth $health): array
    {
        $actor = $this->authorizeAction($r, 'audit.security');
        abort_unless(ExecutionProfile::shared(), 404);
        Audit::record($actor, 'operations.view', 'foundation', 'shared_cron');

        return $health->snapshot();
    }

    public function audit(Request $r): array
    {
        $this->authorizeAction($r, 'audit.security');

        return DB::table('audit_events')->latest('id')->limit(100)->get(['actor_id', 'action', 'subject_kind', 'subject_key', 'created_at', 'correlation'])->all();
    }
}
