<?php

namespace App;

use App\Models\AdminUser;
use App\Models\BundleItem;
use App\Models\Promotion;
use App\Models\PromotionUse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PromotionEngine
{
    public function __construct(private StaffAccess $access, private Catalogue $catalogue) {}

    public function savePromotion(AdminUser $actor, ?int $id, array $data, array $bundleItems, int $expectedVersion): Promotion
    {
        $isBundle = ($data['kind'] ?? 'COUPON') === 'BUNDLE';
        $permission = $isBundle ? 'bundles.edit' : ($id ? 'promotions.edit' : 'promotions.create');

        return $this->access->execute($actor->id, $permission, 'promotion:'.($id ?? 'new'), [], function () use ($actor, $id, $data, $bundleItems, $expectedVersion, $isBundle) {
            $discountValue = (int) $data['discount_value'];
            $discountType = $data['discount_type'];
            abort_if($discountValue <= 0, 422);
            if ($discountType === 'PERCENTAGE') {
                abort_if($discountValue > 9000, 422);
            }

            $code = ! empty($data['code']) ? strtoupper(trim((string) $data['code'])) : null;
            if ($code) {
                $dup = Promotion::where('code', $code)->when($id, fn ($q) => $q->where('id', '!=', $id))->exists();
                abort_if($dup, 409);
            }

            $fields = [
                'code' => $code,
                'name' => $data['name'],
                'kind' => $data['kind'],
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'min_order_paise' => isset($data['min_order_paise']) && $data['min_order_paise'] !== '' ? (int) $data['min_order_paise'] : null,
                'max_discount_paise' => isset($data['max_discount_paise']) && $data['max_discount_paise'] !== '' ? (int) $data['max_discount_paise'] : null,
                'usage_limit' => isset($data['usage_limit']) && $data['usage_limit'] !== '' ? (int) $data['usage_limit'] : null,
                'per_customer_limit' => max(1, (int) ($data['per_customer_limit'] ?? 1)),
                'stackable' => (bool) ($data['stackable'] ?? false),
                'exclude_from_coupons' => $isBundle ? true : (bool) ($data['exclude_from_coupons'] ?? false),
                'starts_at' => ! empty($data['starts_at']) ? Carbon::parse($data['starts_at']) : null,
                'ends_at' => ! empty($data['ends_at']) ? Carbon::parse($data['ends_at']) : null,
            ];

            if ($id) {
                $promo = Promotion::lockForUpdate()->findOrFail($id);
                abort_unless($promo->version === $expectedVersion, 409);
                $promo->forceFill($fields + ['version' => $promo->version + 1])->save();
            } else {
                $promo = Promotion::create($fields + [
                    'status' => 'DRAFT',
                    'version' => 1,
                    'created_by' => $actor->id,
                ]);
            }

            if ($isBundle) {
                BundleItem::where('promotion_id', $promo->id)->delete();
                foreach ($bundleItems as $item) {
                    if (empty($item['variant_id'])) {
                        continue;
                    }
                    BundleItem::create([
                        'promotion_id' => $promo->id,
                        'variant_id' => (int) $item['variant_id'],
                        'quantity' => max(1, (int) ($item['quantity'] ?? 1)),
                    ]);
                }
            }

            $promo = $this->enforceBundleSafety($promo);

            DB::table('promotion_versions')->insert([
                'promotion_id' => $promo->id,
                'version' => $promo->version,
                'snapshot' => json_encode($promo->toArray() + ['items' => $promo->bundleItems()->get(['variant_id', 'quantity'])->toArray()], JSON_THROW_ON_ERROR),
                'actor_id' => $actor->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $promo->fresh();
        });
    }

    public function setStatus(AdminUser $actor, int $id, string $status, ?string $reason, int $expectedVersion): Promotion
    {
        $promo = Promotion::findOrFail($id);
        $permission = $promo->kind === 'BUNDLE' ? 'bundles.edit' : 'promotions.edit';

        return $this->access->execute($actor->id, $permission, 'promotion:'.$id, [], function () use ($id, $status, $reason, $expectedVersion) {
            abort_unless(in_array($status, ['DRAFT', 'ACTIVE', 'SUSPENDED', 'ENDED'], true), 422);
            $promo = Promotion::lockForUpdate()->findOrFail($id);
            abort_unless($promo->version === $expectedVersion, 409);

            if ($status === 'ACTIVE' && $promo->kind === 'BUNDLE') {
                $check = $this->evaluateBundleAvailability($promo);
                if (! $check['available']) {
                    $promo->forceFill([
                        'status' => 'SUSPENDED',
                        'suspend_reason' => implode('; ', $check['issues']),
                        'version' => $promo->version + 1,
                    ])->save();

                    return $promo->fresh();
                }
            }

            $promo->forceFill([
                'status' => $status,
                'suspend_reason' => $status === 'SUSPENDED' ? ($reason ?: 'Suspended by staff') : null,
                'version' => $promo->version + 1,
            ])->save();

            return $promo->fresh();
        });
    }

    public function evaluateBundleAvailability(Promotion $bundle): array
    {
        $items = $bundle->bundleItems()->get();
        if ($items->isEmpty()) {
            return ['available' => false, 'component_sum_paise' => 0, 'bundle_price_paise' => 0, 'issues' => ['Bundle has no components']];
        }

        $variants = $this->catalogue->query(false)->whereIn('v.id', $items->pluck('variant_id'))->get()->keyBy('id');
        $settings = DB::table('catalogue_settings')->first();
        $issues = [];
        $componentSum = 0;

        foreach ($items as $line) {
            $v = $variants->get($line->variant_id);
            if (! $v || $v->status !== 'published' || $v->regular === null) {
                $issues[] = 'Unpublished or unpriced component #'.$line->variant_id;

                continue;
            }
            $avail = $this->catalogue->available($v, $settings)->listing();
            $availableQty = max(0, (int) $v->physical - (int) $v->held);
            if (! $avail['purchasable'] || $availableQty < $line->quantity) {
                $issues[] = $v->genzpc_sku.' insufficient stock';
            }
            $unit = (int) ($v->sale ?? $v->regular);
            $componentSum += $unit * $line->quantity;
        }

        $bundlePrice = match ($bundle->discount_type) {
            'FIXED_PRICE' => (int) $bundle->discount_value,
            'FLAT_AMOUNT' => max(0, $componentSum - (int) $bundle->discount_value),
            'PERCENTAGE' => max(0, (int) round($componentSum * (10000 - (int) $bundle->discount_value) / 10000)),
            default => $componentSum,
        };

        if ($bundle->discount_type === 'FIXED_PRICE' && $componentSum > 0 && $bundlePrice >= $componentSum) {
            $issues[] = 'Fixed price >= component sum';
        }

        return [
            'available' => $issues === [],
            'component_sum_paise' => $componentSum,
            'bundle_price_paise' => $bundlePrice,
            'issues' => $issues,
        ];
    }

    public function updatePolicy(AdminUser $actor, bool $allowStacking, int $maxCouponDiscountPercent, int $expectedVersion): int
    {
        $this->access->require($actor, 'promotions.policy');
        abort_if($maxCouponDiscountPercent < 1 || $maxCouponDiscountPercent > 90, 422);

        return app(SettingVersionStore::class)->append($actor->id, 'promotions', 'policy', $expectedVersion, [
            'allow_stacking' => $allowStacking,
            'exclude_bundles_from_coupons' => true,
            'max_coupon_discount_percent' => $maxCouponDiscountPercent,
        ], now());
    }

    public function restoreOnRefund(int $orderId, int $actorId): bool
    {
        $uses = PromotionUse::where('order_id', $orderId)->where('status', 'APPLIED')->lockForUpdate()->get();
        if ($uses->isEmpty()) {
            return false;
        }

        foreach ($uses as $use) {
            DB::table('promotion_uses')->where('id', $use->id)->update(['status' => 'RESTORED', 'restored_at' => now(), 'updated_at' => now()]);
            $promo = Promotion::lockForUpdate()->find($use->promotion_id);
            if ($promo && $promo->times_used > 0) {
                $promo->forceFill(['times_used' => $promo->times_used - 1])->save();
            }
            Audit::record($actorId, 'promotion.restored', 'promotion', $use->promotion_id, ['order_id' => $orderId]);
        }

        return true;
    }

    private function enforceBundleSafety(Promotion $promo): Promotion
    {
        if ($promo->kind !== 'BUNDLE') {
            return $promo;
        }

        $check = $this->evaluateBundleAvailability($promo);
        if ($promo->discount_type === 'FIXED_PRICE' && ! $check['available'] && $check['component_sum_paise'] > 0 && $check['bundle_price_paise'] >= $check['component_sum_paise']) {
            $promo->forceFill([
                'status' => 'SUSPENDED',
                'suspend_reason' => 'Fixed price exceeds or equals component total',
            ])->save();
        }

        return $promo;
    }
}
