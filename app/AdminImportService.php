<?php

namespace App;

use App\Models\AdminUser;
use App\Models\ImportChange;
use App\Models\ImportRun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminImportService
{
    public function __construct(private StaffAccess $access, private Catalogue $catalogue) {}

    public function preview(AdminUser $actor, string $kind, string $filename, array $rows): ImportRun
    {
        $permission = $this->permissionForKind($kind);

        return $this->access->execute($actor->id, $permission, 'import:'.$kind, [], function () use ($actor, $kind, $filename, $rows) {
            abort_unless($rows !== [] && count($rows) <= 500, 422);
            $valid = [];
            $conflicts = [];

            foreach ($rows as $index => $row) {
                $sku = trim((string) ($row['sku'] ?? ''));
                $variant = DB::table('variants as v')
                    ->join('stock_balances as sb', 'sb.variant_id', '=', 'v.id')
                    ->where('v.genzpc_sku', $sku)
                    ->select('v.*', 'sb.physical', 'sb.version as stock_version')
                    ->first();

                if (! $variant) {
                    $conflicts[] = ['row' => $index + 1, 'sku' => $sku, 'reason' => 'SKU not found'];

                    continue;
                }

                $expectedVersion = (int) ($row['version'] ?? ($kind === 'STOCK' ? $variant->stock_version : $variant->version));
                $currentVersion = $kind === 'STOCK' ? (int) $variant->stock_version : (int) $variant->version;
                if ($expectedVersion !== $currentVersion) {
                    $conflicts[] = ['row' => $index + 1, 'sku' => $sku, 'reason' => 'Version conflict (expected '.$expectedVersion.', current '.$currentVersion.')'];

                    continue;
                }

                $valid[] = ['variant_id' => $variant->id, 'sku' => $sku, 'row' => $row, 'current_version' => $currentVersion];
            }

            return ImportRun::create([
                'kind' => $kind,
                'filename' => Str::limit($filename, 150, ''),
                'status' => 'PREVIEWED',
                'row_count' => count($rows),
                'applied_count' => 0,
                'conflict_count' => count($conflicts),
                'summary' => ['valid' => $valid, 'conflicts' => $conflicts],
                'actor_id' => $actor->id,
                'version' => 1,
            ]);
        });
    }

    public function commit(AdminUser $actor, int $runId, int $expectedVersion): ImportRun
    {
        $run = ImportRun::findOrFail($runId);
        $permission = $this->permissionForKind($run->kind);

        return $this->access->execute($actor->id, $permission, 'import_run:'.$runId, [], function () use ($actor, $runId, $expectedVersion) {
            $run = ImportRun::lockForUpdate()->findOrFail($runId);
            abort_unless($run->version === $expectedVersion && $run->status === 'PREVIEWED', 409);

            $settings = DB::table('catalogue_settings')->lockForUpdate()->first();
            $valid = $run->summary['valid'] ?? [];
            $applied = 0;

            foreach ($valid as $entry) {
                $variantId = (int) $entry['variant_id'];
                $row = $entry['row'];
                if ($run->kind === 'STOCK') {
                    $balance = DB::table('stock_balances')->where('variant_id', $variantId)->lockForUpdate()->first();
                    abort_unless($balance && (int) $balance->version === (int) $entry['current_version'], 409);
                    $qty = (int) ($row['physical'] ?? $balance->physical);
                    abort_if($qty < 0, 422);
                    $newVersion = $balance->version + 1;
                    DB::table('stock_movements')->insert([
                        'variant_id' => $variantId,
                        'event_key' => (string) Str::uuid(),
                        'before_qty' => $balance->physical,
                        'delta' => $qty - $balance->physical,
                        'after_qty' => $qty,
                        'reason' => 'Bulk import #'.$run->id,
                        'actor_id' => $actor->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    DB::table('stock_balances')->where('variant_id', $variantId)->update([
                        'physical' => $qty,
                        'version' => $newVersion,
                        'updated_at' => now(),
                    ]);
                    ImportChange::create([
                        'import_run_id' => $run->id,
                        'target_table' => 'stock_balances',
                        'target_id' => $variantId,
                        'before_data' => ['physical' => $balance->physical],
                        'after_data' => ['physical' => $qty],
                        'before_version' => $balance->version,
                        'applied_version' => $newVersion,
                    ]);
                    $full = $this->catalogue->query(false)->where('v.id', $variantId)->first();
                    if ($full) {
                        $this->catalogue->refreshAlert($full, $settings);
                    }
                } elseif ($run->kind === 'PRICES') {
                    $variant = DB::table('variants')->where('id', $variantId)->lockForUpdate()->first();
                    abort_unless($variant && (int) $variant->version === (int) $entry['current_version'], 409);
                    $regular = isset($row['regular']) ? (int) round((float) $row['regular'] * 100) : $variant->regular;
                    $sale = isset($row['sale']) && $row['sale'] !== '' ? (int) round((float) $row['sale'] * 100) : null;
                    $mrp = isset($row['mrp']) && $row['mrp'] !== '' ? (int) round((float) $row['mrp'] * 100) : $variant->mrp;
                    $gst = isset($row['gst']) ? (float) $row['gst'] : $variant->gst;
                    abort_if($regular <= 0 || ($sale !== null && $sale >= $regular), 422);
                    $newVersion = $variant->version + 1;
                    $before = ['regular' => $variant->regular, 'sale' => $variant->sale, 'mrp' => $variant->mrp, 'gst' => $variant->gst];
                    $after = ['regular' => $regular, 'sale' => $sale, 'mrp' => $mrp, 'gst' => $gst];
                    DB::table('variants')->where('id', $variantId)->update($after + ['version' => $newVersion, 'updated_at' => now()]);
                    ImportChange::create([
                        'import_run_id' => $run->id,
                        'target_table' => 'variants',
                        'target_id' => $variantId,
                        'before_data' => $before,
                        'after_data' => $after,
                        'before_version' => $variant->version,
                        'applied_version' => $newVersion,
                    ]);
                } else {
                    $variant = DB::table('variants')->where('id', $variantId)->lockForUpdate()->first();
                    abort_unless($variant && (int) $variant->version === (int) $entry['current_version'], 409);
                    $newVersion = $variant->version + 1;
                    $before = ['option_label' => $variant->option_label, 'model' => $variant->model, 'manufacturer_sku' => $variant->manufacturer_sku];
                    $after = [
                        'option_label' => (string) ($row['option_label'] ?? $variant->option_label),
                        'model' => $row['model'] ?? $variant->model,
                        'manufacturer_sku' => $row['manufacturer_sku'] ?? $variant->manufacturer_sku,
                    ];
                    DB::table('variants')->where('id', $variantId)->update($after + ['version' => $newVersion, 'updated_at' => now()]);
                    ImportChange::create([
                        'import_run_id' => $run->id,
                        'target_table' => 'variants',
                        'target_id' => $variantId,
                        'before_data' => $before,
                        'after_data' => $after,
                        'before_version' => $variant->version,
                        'applied_version' => $newVersion,
                    ]);
                }
                $applied++;
            }

            $run->forceFill([
                'status' => 'COMMITTED',
                'applied_count' => $applied,
                'committed_at' => now(),
                'version' => $run->version + 1,
            ])->save();

            return $run->fresh();
        });
    }

    public function rollback(AdminUser $actor, int $runId, int $expectedVersion): ImportRun
    {
        $run = ImportRun::findOrFail($runId);
        $this->access->require($actor, 'import.rollback');
        $this->access->require($actor, $this->permissionForKind($run->kind));

        return $this->access->execute($actor->id, 'import.rollback', 'import_run:'.$runId, [], function () use ($actor, $runId, $expectedVersion) {
            $run = ImportRun::lockForUpdate()->findOrFail($runId);
            abort_unless($run->version === $expectedVersion && $run->status === 'COMMITTED', 409);
            $settings = DB::table('catalogue_settings')->lockForUpdate()->first();

            foreach ($run->changes()->get() as $change) {
                if ($change->target_table === 'stock_balances') {
                    $bal = DB::table('stock_balances')->where('variant_id', $change->target_id)->lockForUpdate()->first();
                    abort_unless($bal && (int) $bal->version === (int) $change->applied_version, 409);
                    $beforeQty = (int) ($change->before_data['physical'] ?? $bal->physical);
                    DB::table('stock_movements')->insert([
                        'variant_id' => $change->target_id,
                        'event_key' => (string) Str::uuid(),
                        'before_qty' => $bal->physical,
                        'delta' => $beforeQty - $bal->physical,
                        'after_qty' => $beforeQty,
                        'reason' => 'Rollback import #'.$run->id,
                        'actor_id' => $actor->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    DB::table('stock_balances')->where('variant_id', $change->target_id)->update([
                        'physical' => $beforeQty,
                        'version' => $bal->version + 1,
                        'updated_at' => now(),
                    ]);
                    $full = $this->catalogue->query(false)->where('v.id', $change->target_id)->first();
                    if ($full) {
                        $this->catalogue->refreshAlert($full, $settings);
                    }
                } elseif ($change->target_table === 'variants') {
                    $v = DB::table('variants')->where('id', $change->target_id)->lockForUpdate()->first();
                    abort_unless($v && (int) $v->version === (int) $change->applied_version, 409);
                    DB::table('variants')->where('id', $change->target_id)->update($change->before_data + [
                        'version' => $v->version + 1,
                        'updated_at' => now(),
                    ]);
                }
            }

            $run->forceFill([
                'status' => 'ROLLED_BACK',
                'rolled_back_at' => now(),
                'rolled_back_by' => $actor->id,
                'version' => $run->version + 1,
            ])->save();

            return $run->fresh();
        });
    }

    private function permissionForKind(string $kind): string
    {
        return match ($kind) {
            'STOCK' => 'stock.import',
            'PRICES' => 'import.prices',
            'CATALOGUE' => 'import.catalogue',
            default => abort(422),
        };
    }
}
