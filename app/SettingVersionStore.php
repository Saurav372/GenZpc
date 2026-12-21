<?php

namespace App;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;

class SettingVersionStore
{
    /** Internal storage only: callers must authorize and validate non-secret keys and values. */
    public function effective(string $scope, string $name, CarbonInterface $at): ?array
    {
        $row = DB::table('setting_versions')->where('scope', $scope)->where('name', $name)->where('effective_at', '<=', $at)->orderByDesc('version')->first();

        return $row === null ? null : ['version' => (int) $row->version, 'value' => json_decode($row->value, true, 512, JSON_THROW_ON_ERROR), 'effective_at' => $row->effective_at];
    }

    public function append(int $actorId, string $scope, string $name, int $expectedVersion, mixed $value, CarbonInterface $effectiveAt, ?string $reason = null): int
    {
        if ($actorId < 1 || $expectedVersion < 0 || $scope === '' || $name === '' || strlen($scope) > 64 || strlen($name) > 128) {
            throw new InvalidArgumentException('Invalid setting identity or version');
        }
        $encoded = json_encode($value, JSON_THROW_ON_ERROR);

        return DB::transaction(function () use ($actorId, $scope, $name, $expectedVersion, $value, $effectiveAt, $reason, $encoded) {
            $previous = DB::table('setting_versions')->where('scope', $scope)->where('name', $name)->orderByDesc('version')->lockForUpdate()->first();
            if ((int) ($previous->version ?? 0) !== $expectedVersion) {
                throw new LogicException('Setting version conflict');
            }
            $version = $expectedVersion + 1;
            $before = $previous === null ? null : json_decode($previous->value, true, 512, JSON_THROW_ON_ERROR);
            $changeSet = json_encode(['scope' => $scope, 'name' => $name, 'before_version' => $expectedVersion, 'before' => $before, 'after_version' => $version, 'after' => $value, 'effective_at' => $effectiveAt->toIso8601String()], JSON_THROW_ON_ERROR);
            $now = now();
            DB::table('setting_versions')->insert(['scope' => $scope, 'name' => $name, 'version' => $version, 'value' => $encoded, 'changed_by' => $actorId, 'effective_at' => $effectiveAt, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('audit_events')->insert(['actor_id' => $actorId, 'subject_kind' => 'setting', 'subject_key' => hash('sha256', json_encode([$scope, $name], JSON_THROW_ON_ERROR)), 'correlation' => (string) Str::uuid(), 'action' => 'setting.versioned', 'change_set' => $changeSet, 'reason' => $reason, 'created_at' => $now, 'updated_at' => $now]);

            return $version;
        }, 3);
    }
}
