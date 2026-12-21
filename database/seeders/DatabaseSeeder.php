<?php

namespace Database\Seeders;

use App\Audit;
use App\StaffMatrix;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            foreach (StaffMatrix::Roles as $alias => $code) {
                $roles[$alias] = DB::table('roles')->where('code', $code)->value('id') ?? DB::table('roles')->insertGetId(['code' => $code, 'name' => ucwords(str_replace('_', ' ', $code)), 'system_role' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
            $added = 0;
            foreach (StaffMatrix::Matrix as $codes => $defaults) {
                foreach (explode(' ', $codes) as $code) {
                    if (DB::table('permissions')->where('code', $code)->exists()) {
                        continue;
                    }
                    $id = DB::table('permissions')->insertGetId(['code' => $code, 'description' => $code, 'sa_only' => $defaults === '', 'created_at' => now(), 'updated_at' => now()]);
                    foreach (explode(' ', trim('SA '.($defaults === 'grant' ? '' : $defaults))) as $entry) {
                        [$alias,$scope] = array_pad(explode(':', $entry), 2, 'all');
                        DB::table('role_permissions')->insert(['role_id' => $roles[$alias], 'permission_id' => $id, 'scope' => $scope, 'created_at' => now(), 'updated_at' => now()]);
                    }
                    $added++;
                }
            }
            if ($added) {
                Audit::record(null, 'permissions.seeded', 'roles', 'c0', ['permissions' => $added]);
            }
        });
    }
}
