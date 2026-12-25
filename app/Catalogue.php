<?php

namespace App;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Catalogue
{
    public function query(bool $public = true): Builder
    {
        $reserved = DB::table('stock_reservations')->selectRaw('variant_id,sum(quantity) as held')->whereIn('state', ['HELD', 'COMMITTED'])->groupBy('variant_id');
        $latest = DB::table('spec_versions')->selectRaw('variant_id,max(version) as latest')->groupBy('variant_id');
        $q = DB::table('variants as v')->join('products as p', 'p.id', '=', 'v.product_id')->join('brands as b', 'b.id', '=', 'p.brand_id')->join('categories as c', 'c.id', '=', 'p.primary_category_id')->join('manufacturers as m', 'm.id', '=', 'v.manufacturer_id')->join('stock_balances as s', 's.variant_id', '=', 'v.id')->leftJoinSub($reserved, 'r', 'r.variant_id', '=', 'v.id')->leftJoinSub($latest, 'l', 'l.variant_id', '=', 'v.id')->leftJoin('spec_versions as sv', fn ($j) => $j->on('sv.variant_id', '=', 'v.id')->on('sv.version', '=', 'l.latest'))
            ->select('v.*', 'p.name', 'p.slug', 'p.short_description', 'p.version as product_version', 'p.status as product_status', 'c.id as category_id', 'c.name as category', 'c.attributes', 'b.name as brand', 'm.name as manufacturer', 's.physical', 's.low_override', 's.version as stock_version', 'sv.specs', 'l.latest')->selectRaw('coalesce(r.held,0) as held');
        if ($public) {
            $q->where('v.status', 'published')->where('p.status', 'published')->whereNull('p.archived_at')->whereNull('v.archived_at')->whereNull('c.archived_at')->whereNotNull('v.image')->whereNotNull('v.regular');
        }

        return $q;
    }

    public function available(object $row, object $settings): StockAvailability
    {
        return new StockAvailability($row->physical, $row->held, $settings->low_threshold ?? 0, $row->low_override, $settings->display_threshold);
    }

    public function items(): Collection
    {
        $settings = DB::table('catalogue_settings')->first();
        $reviews = DB::table('reviews as r')->join('review_eligibilities as e', 'r.eligibility_id', '=', 'e.id')->where('r.moderation', 'approved')->select('e.product_id', 'r.rating', 'r.body', 'r.created_at')->latest('r.created_at')->get()->groupBy('product_id');

        return $this->query()->orderBy('v.id')->get()->map(function ($row) use ($settings, $reviews) {
            $list = $this->available($row, $settings)->listing();
            $specs = json_decode($row->specs ?? '{}', true);
            $attributes = json_decode($row->attributes, true);
            $values = [];
            foreach ($attributes as $key) {
                $values[$key] = $specs[$key] ?? 'Not provided';
            }

            return $list + ['id' => $row->id, 'product' => $row->product_id, 'category' => $row->category, 'categoryId' => $row->category_id, 'brand' => $row->brand, 'sku' => $row->genzpc_sku, 'name' => $row->name, 'option' => $row->option_label, 'description' => $row->short_description, 'price' => $row->sale ?? $row->regular, 'regular' => $row->regular, 'image' => str_starts_with($row->image, 'part-') ? '/'.$row->image : '/images/'.$row->image, 'specs' => $values, 'reviews' => $reviews->get($row->product_id, collect())->values()];
        });
    }

    public function refreshAlert(object $row, object $settings): void
    {
        $alert = DB::table('low_stock_alerts')->where('variant_id', $row->id);
        $open = (clone $alert)->whereNull('cleared_at')->exists();
        $threshold = $row->low_override ?? $settings->low_threshold;
        if ($threshold === null) {
            if ($open) {
                $alert->update(['cleared_at' => now()]);
            }

            return;
        }
        $change = $this->available($row, $settings)->alertChange($open);
        if ($change === 'open') {
            DB::table('low_stock_alerts')->updateOrInsert(['variant_id' => $row->id], ['opened_at' => now(), 'threshold' => $threshold, 'cleared_at' => null]);
        } elseif ($open) {
            $alert->update(['threshold' => $threshold, 'cleared_at' => $change === 'clear' ? now() : null]);
        }
    }
}
