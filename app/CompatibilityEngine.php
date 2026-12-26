<?php

namespace App;

use App\Models\AdminUser;
use App\Models\CompatibilityRule;
use App\Models\PeripheralRule;
use App\Models\RuleVersion;
use Illuminate\Support\Str;

class CompatibilityEngine
{
    public function __construct(private StaffAccess $access) {}

    public function saveRule(AdminUser $actor, ?int $ruleId, array $data, int $expectedVersion): CompatibilityRule
    {
        $permission = $ruleId ? 'rules.edit' : 'rules.create';

        return $this->access->execute($actor->id, $permission, 'compatibility_rule:'.($ruleId ?? 'new'), [], function () use ($actor, $ruleId, $data, $expectedVersion) {
            $isSuperAdmin = $this->access->allows($actor, 'rules.override');
            if ($ruleId) {
                $rule = CompatibilityRule::lockForUpdate()->findOrFail($ruleId);
                abort_unless($rule->version === $expectedVersion, 409);
                if ($rule->owner_role === 'super_admin' && ! $isSuperAdmin) {
                    $this->access->require($actor, 'rules.override');
                }
                $nextVersion = $rule->version + 1;
                $rule->forceFill([
                    'name' => $data['name'],
                    'severity' => $data['severity'],
                    'source_category' => $data['source_category'],
                    'target_category' => $data['target_category'],
                    'rule_type' => $data['rule_type'],
                    'source_attribute' => $data['source_attribute'],
                    'target_attribute' => $data['target_attribute'],
                    'margin_value' => (int) ($data['margin_value'] ?? 0),
                    'message' => $data['message'],
                    'version' => $nextVersion,
                    'updated_by' => $actor->id,
                ])->save();
            } else {
                $code = strtoupper(Str::slug($data['code'] ?? $data['name'], '_'));
                abort_if(CompatibilityRule::where('code', $code)->exists(), 409);
                $rule = CompatibilityRule::create([
                    'code' => $code,
                    'name' => $data['name'],
                    'severity' => $data['severity'],
                    'enabled' => false,
                    'owner_role' => $isSuperAdmin ? 'super_admin' : 'admin',
                    'source_category' => $data['source_category'],
                    'target_category' => $data['target_category'],
                    'rule_type' => $data['rule_type'],
                    'source_attribute' => $data['source_attribute'],
                    'target_attribute' => $data['target_attribute'],
                    'margin_value' => (int) ($data['margin_value'] ?? 0),
                    'message' => $data['message'],
                    'version' => 1,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);
                $nextVersion = 1;
            }

            RuleVersion::create([
                'rule_id' => $rule->id,
                'version' => $nextVersion,
                'definition' => [
                    'severity' => $rule->severity,
                    'source_category' => $rule->source_category,
                    'target_category' => $rule->target_category,
                    'rule_type' => $rule->rule_type,
                    'source_attribute' => $rule->source_attribute,
                    'target_attribute' => $rule->target_attribute,
                    'margin_value' => $rule->margin_value,
                    'message' => $rule->message,
                ],
                'state' => 'draft',
                'test_passed' => false,
                'actor_id' => $actor->id,
            ]);

            return $rule->fresh();
        });
    }

    public function testRule(AdminUser $actor, int $ruleId, array $variantIds = []): array
    {
        return $this->access->execute($actor->id, 'rules.test', 'compatibility_rule:'.$ruleId, [], function () use ($ruleId, $variantIds) {
            $rule = CompatibilityRule::lockForUpdate()->findOrFail($ruleId);
            $version = RuleVersion::where('rule_id', $rule->id)->where('version', $rule->version)->lockForUpdate()->firstOrFail();

            $findings = [];
            if ($variantIds !== []) {
                $findings = $this->runRuleAcrossVariants($rule, $variantIds);
            }

            $valid = $rule->source_category !== '' && $rule->target_category !== '' && $rule->source_attribute !== '' && $rule->target_attribute !== '' && $rule->message !== '';
            abort_unless($valid, 422);

            $version->forceFill([
                'state' => 'tested',
                'test_passed' => true,
                'tested_at' => now(),
            ])->save();

            return ['passed' => true, 'version' => $rule->version, 'findings' => $findings];
        });
    }

    public function publishRule(AdminUser $actor, int $ruleId, int $expectedVersion): CompatibilityRule
    {
        return $this->access->execute($actor->id, 'rules.publish', 'compatibility_rule:'.$ruleId, [], function () use ($actor, $ruleId, $expectedVersion) {
            $rule = CompatibilityRule::lockForUpdate()->findOrFail($ruleId);
            abort_unless($rule->version === $expectedVersion, 409);
            if ($rule->owner_role === 'super_admin' && ! $this->access->allows($actor, 'rules.override')) {
                $this->access->require($actor, 'rules.override');
            }
            $version = RuleVersion::where('rule_id', $rule->id)->where('version', $rule->version)->lockForUpdate()->firstOrFail();
            abort_unless($version->test_passed, 422);

            $version->forceFill(['state' => 'published', 'published_at' => now()])->save();
            $rule->forceFill(['published_version' => $rule->version, 'enabled' => true, 'updated_by' => $actor->id])->save();

            return $rule->fresh();
        });
    }

    public function setRuleEnabled(AdminUser $actor, int $ruleId, bool $enabled, int $expectedVersion): CompatibilityRule
    {
        $permission = $enabled ? 'rules.enable' : 'rules.disable';

        return $this->access->execute($actor->id, $permission, 'compatibility_rule:'.$ruleId, [], function () use ($actor, $ruleId, $enabled, $expectedVersion) {
            $rule = CompatibilityRule::lockForUpdate()->findOrFail($ruleId);
            abort_unless($rule->version === $expectedVersion, 409);
            if ($rule->owner_role === 'super_admin' && ! $this->access->allows($actor, 'rules.override')) {
                $this->access->require($actor, 'rules.override');
            }
            abort_if($enabled && $rule->published_version === null, 422);

            $rule->forceFill(['enabled' => $enabled, 'version' => $rule->version + 1, 'updated_by' => $actor->id])->save();

            return $rule->fresh();
        });
    }

    public function savePeripheralRule(AdminUser $actor, ?int $id, array $data, int $expectedVersion): PeripheralRule
    {
        $permission = $id ? 'rules.edit' : 'rules.create';

        return $this->access->execute($actor->id, $permission, 'peripheral_rule:'.($id ?? 'new'), [], function () use ($actor, $id, $data, $expectedVersion) {
            if ($id) {
                $rule = PeripheralRule::lockForUpdate()->findOrFail($id);
                abort_unless($rule->version === $expectedVersion, 409);
                $rule->forceFill([
                    'name' => $data['name'],
                    'source_category' => $data['source_category'],
                    'target_category' => $data['target_category'],
                    'rule_kind' => $data['rule_kind'],
                    'message' => $data['message'],
                    'enabled' => (bool) ($data['enabled'] ?? true),
                    'version' => $rule->version + 1,
                ])->save();

                return $rule->fresh();
            }

            $code = strtoupper(Str::slug($data['code'] ?? $data['name'], '_'));
            abort_if(PeripheralRule::where('code', $code)->exists(), 409);

            return PeripheralRule::create([
                'code' => $code,
                'name' => $data['name'],
                'source_category' => $data['source_category'],
                'target_category' => $data['target_category'],
                'rule_kind' => $data['rule_kind'],
                'message' => $data['message'],
                'enabled' => (bool) ($data['enabled'] ?? true),
                'version' => 1,
                'created_by' => $actor->id,
            ]);
        });
    }

    /** @param list<array{variant:string|int,slot?:string,quantity?:int}> $components */
    public function evaluate(array $components, int $ruleVersion = 0): array
    {
        $ids = array_values(array_unique(array_map(fn (array $item) => (int) ($item['variant'] ?? 0), $components)));
        $rows = app(Catalogue::class)->query(false)->whereIn('v.id', $ids ?: [0])->get();
        $byCategory = [];
        foreach ($rows as $row) {
            $byCategory[$row->category] = [
                'id' => $row->id,
                'specs' => json_decode($row->specs ?? '{}', true) ?: [],
            ];
        }

        $findings = [];
        $requiresSignOff = false;
        foreach (CompatibilityRule::where('enabled', true)->whereNotNull('published_version')->get() as $rule) {
            if ($ruleVersion > 0 && $rule->published_version > $ruleVersion) {
                continue;
            }
            $issue = $this->checkRulePair($rule, $byCategory);
            if ($issue !== null) {
                $findings[] = $issue;
                if ($rule->severity === 'WARNING') {
                    $requiresSignOff = true;
                }
            }
        }

        $presentCategories = array_keys($byCategory);
        $missing = [];
        foreach (PeripheralRule::where('enabled', true)->where('rule_kind', 'REQUIRES')->get() as $pRule) {
            if (in_array($pRule->source_category, $presentCategories, true) && ! in_array($pRule->target_category, $presentCategories, true)) {
                $missing[] = $pRule->target_category;
            }
        }

        return [
            'rules' => $findings,
            'missing' => array_values(array_unique($missing)),
            'requiresSignOff' => $requiresSignOff || $findings !== [],
        ];
    }

    private function runRuleAcrossVariants(CompatibilityRule $rule, array $variantIds): array
    {
        $rows = app(Catalogue::class)->query(false)->whereIn('v.id', $variantIds)->get();
        $byCategory = [];
        foreach ($rows as $row) {
            $byCategory[$row->category] = ['id' => $row->id, 'specs' => json_decode($row->specs ?? '{}', true) ?: []];
        }
        $issue = $this->checkRulePair($rule, $byCategory);

        return $issue ? [$issue] : [];
    }

    private function checkRulePair(CompatibilityRule $rule, array $byCategory): ?array
    {
        if (! isset($byCategory[$rule->source_category], $byCategory[$rule->target_category])) {
            return null;
        }
        $sourceVal = $byCategory[$rule->source_category]['specs'][$rule->source_attribute] ?? null;
        $targetVal = $byCategory[$rule->target_category]['specs'][$rule->target_attribute] ?? null;
        if ($sourceVal === null || $targetVal === null || $sourceVal === 'Not provided' || $targetVal === 'Not provided') {
            return null;
        }

        $mismatch = match ($rule->rule_type) {
            'EXACT_MATCH' => strtolower(trim((string) $sourceVal)) !== strtolower(trim((string) $targetVal)),
            'MAX_LIMIT' => ((float) preg_replace('/[^0-9.]/', '', (string) $sourceVal)) > ((float) preg_replace('/[^0-9.]/', '', (string) $targetVal)) - $rule->margin_value,
            'MIN_LIMIT', 'WATTAGE_MARGIN' => ((float) preg_replace('/[^0-9.]/', '', (string) $targetVal)) < ((float) preg_replace('/[^0-9.]/', '', (string) $sourceVal)) + $rule->margin_value,
            default => false,
        };

        if (! $mismatch) {
            return null;
        }

        return [
            'code' => $rule->code,
            'severity' => $rule->severity,
            'slots' => [$rule->source_category, $rule->target_category],
            'message' => $rule->message,
        ];
    }
}
