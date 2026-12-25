<?php

namespace App;

use App\Jobs\ProcessProductImage;
use App\Jobs\SendRestock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CatalogueEditor
{
    public function __construct(private Catalogue $catalogue, private StaffAccess $access) {}

    public function change(Request $r, string $operation): array
    {
        $action = match ($operation) {
            'create' => 'catalogue.create','edit','archive','publish' => 'catalogue.edit','category' => 'templates.edit','image' => 'media.edit','price' => 'pricing.edit','stock' => 'stock.change','threshold' => 'stock.threshold','defaults' => 'stock.global','moderate' => 'reviews.moderate',default => abort(404)
        };
        $actor = $r->user('staff');
        $this->access->execute($actor->id, $action, $operation, [], function () use ($actor, $operation, $r) {
            if ($operation === 'category') {
                $data = $r->validate(['name' => 'required|string|max:90', 'parent_id' => 'nullable|integer|exists:categories,id', 'attributes' => 'required|string|max:800', 'category_id' => 'nullable|integer|exists:categories,id']);
                $keys = array_values(array_unique(array_filter(array_map('trim', explode(',', $data['attributes'])))));
                abort_if(! $keys || count($keys) > 32 || ! Str::slug($data['name']), 422);
                DB::table('categories')->lockForUpdate()->get();
                $id = $r->integer('category_id');
                $parent = $r->integer('parent_id');
                while ($parent) {
                    abort_if($parent === $id, 422);
                    $parent = DB::table('categories')->where('id', $parent)->value('parent_id');
                }
                $values = ['name' => $data['name'], 'parent_id' => $r->integer('parent_id') ?: null, 'attributes' => json_encode($keys), 'slug' => Str::slug($data['name']), 'updated_at' => now()];
                abort_if(DB::table('categories')->where('slug', $values['slug'])->where('id', '!=', $id)->exists(), 409);
                if ($id) {
                    DB::table('categories')->where('id', $id)->update($values);
                } else {
                    DB::table('categories')->insert($values + ['created_at' => now()]);
                }

                return;
            }
            if ($operation === 'moderate') {
                $data = $r->validate(['review' => 'required|integer', 'decision' => 'required|in:approved,rejected', 'stamp' => 'required|string']);
                $review = DB::table('reviews')->where('id', $data['review'])->where('moderation', 'pending')->lockForUpdate()->first();
                abort_unless($review && hash_equals(hash('sha256', $review->rating.$review->body), $data['stamp']), 409);
                DB::table('reviews')->where('id', $review->id)->update(['moderation' => $data['decision'], 'moderated_at' => now(), 'moderator_id' => $actor->id]);

                return;
            }
            $settings = DB::table('catalogue_settings')->lockForUpdate()->first();
            if ($operation === 'defaults') {
                $this->access->require($actor, 'stock.display');
                $data = $r->validate(['low_threshold' => 'required|integer|between:0,999999', 'display_threshold' => 'required|integer|between:0,999999']);
                DB::table('catalogue_settings')->where('id', 1)->update($data);
                foreach ($this->catalogue->query(false)->get() as $item) {
                    $this->catalogue->refreshAlert($item, (object) $data);
                }
                Audit::record($actor->id, 'stock.global', 'thresholds', 1, $data);

                return;
            }
            if ($operation === 'create' || $operation === 'edit') {
                $this->saveDetails($r, $actor->id, $operation === 'create');

                return;
            }
            $id = $r->integer('id');
            $item = $this->catalogue->query(false)->where('v.id', $id)->lockForUpdate()->first();
            abort_unless($item, 404);
            if ($operation === 'stock' || $operation === 'threshold') {
                $balance = DB::table('stock_balances')->where('variant_id', $id);
                if ($operation === 'threshold') {
                    $r->validate(['low_override' => 'nullable|integer|between:0,999999']);
                    abort_unless($item->stock_version === $r->integer('stock_version'), 409);
                    $item->low_override = $r->filled('low_override') ? $r->integer('low_override') : null;
                    $balance->update(['low_override' => $item->low_override, 'version' => $item->stock_version + 1, 'updated_at' => now()]);
                    Audit::record($actor->id, 'stock.threshold', 'variant', $id, ['threshold' => $item->low_override]);
                } else {
                    $r->validate(['event_key' => 'required|uuid', 'physical' => 'required|integer|between:0,999999', 'reason' => 'required|string|max:255']);
                    $qty = $r->integer('physical');
                    $previous = DB::table('stock_movements')->where('event_key', $r->event_key)->first();
                    if ($previous) {
                        abort_unless($previous->variant_id === $id && $previous->actor_id === $actor->id && $previous->after_qty === $qty && $previous->reason === $r->reason, 409);

                        return;
                    }
                    abort_unless($item->stock_version === $r->integer('stock_version'), 409);
                    abort_if($qty < $item->held || $qty === $item->physical, 422);
                    $before = $this->catalogue->available($item, $settings);
                    $movement = DB::table('stock_movements')->insertGetId(['variant_id' => $id, 'actor_id' => $actor->id, 'event_key' => $r->event_key, 'before_qty' => $item->physical, 'after_qty' => $qty, 'delta' => $qty - $item->physical, 'reason' => $r->reason, 'created_at' => now(), 'updated_at' => now()]);
                    $balance->update(['physical' => $qty, 'version' => $item->stock_version + 1, 'updated_at' => now()]);
                    $item->physical = $qty;
                    if ($item->status === 'published' && $this->catalogue->available($item, $settings)->restockedSince($before)) {
                        foreach (DB::table('restock_subscriptions')->where('variant_id', $id)->whereNull('unsubscribed_at')->pluck('id') as $sub) {
                            $send = DB::table('restock_sends')->insertGetId(['subscription_id' => $sub, 'movement_id' => $movement, 'created_at' => now(), 'updated_at' => now()]);
                            SendRestock::dispatch($send)->afterCommit();
                        }
                    }
                }
                $this->catalogue->refreshAlert($item, $settings);

                return;
            }
            abort_unless($r->integer('version') === $item->version, 409);
            if ($operation === 'image') {
                $r->validate(['file' => 'required|file|mimes:png,jpg,jpeg,webp|max:6144|dimensions:max_width=6000,max_height=6000']);
                $path = $r->file('file')->store('catalogue/originals', 'local');
                abort_unless($path, 500);
                $task = DB::table('media_tasks')->insertGetId(['variant_id' => $id, 'original' => $path, 'state' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
                ProcessProductImage::dispatch($task)->afterCommit();

                return;
            }
            if ($operation === 'price') {
                $r->validate(['regular' => 'required|decimal:0,2|min:0.01|max:99999999', 'sale' => 'nullable|decimal:0,2|min:0.01|lt:regular', 'mrp' => 'nullable|decimal:0,2|gte:regular', 'gst' => 'required|numeric|between:0,100']);
                $values = ['gst' => $r->gst, 'mrp_applicable' => $r->filled('mrp')];
                foreach (['regular', 'sale', 'mrp'] as $key) {
                    $values[$key] = $r->filled($key) ? (int) round($r->input($key) * 100) : null;
                }
            } else {
                $publish = $operation === 'publish';
                if ($publish) {
                    abort_unless($item->regular && $item->gst !== null && $item->image && (! $item->mrp_applicable || $item->mrp) && trim($item->short_description) !== '', 422);
                }
                $values = ['status' => $publish ? 'published' : 'archived', 'archived_at' => $publish ? null : now()];
            }
            DB::table('variants')->where('id', $id)->update($values + ['updated_at' => now(), 'version' => $item->version + 1]);
            Audit::record($actor->id, $operation, 'variant', $id, $values);
        });

        return ['ok' => true];
    }

    private function saveDetails(Request $r, int $actor, bool $create): void
    {
        $r->validate(['product_id' => 'nullable|integer|exists:products,id', 'manufacturer' => 'required|string|max:100', 'option_label' => 'required|string|max:100', 'revision' => 'nullable|string|max:40', 'model' => 'nullable|string|max:100', 'manufacturer_sku' => 'nullable|string|max:100', 'specs' => 'nullable|array|max:32', 'specs.*' => 'nullable|string|max:180']);
        $identity = function (string $table, string $name): int {
            DB::table($table)->insertOrIgnore(['name' => trim($name), 'created_at' => now(), 'updated_at' => now()]);

            return DB::table($table)->where('name', trim($name))->value('id');
        };
        $item = $create ? null : $this->catalogue->query(false)->where('v.id', $r->integer('id'))->lockForUpdate()->first();
        if (! $create) {
            abort_unless($item && $item->version === $r->integer('version') && $item->product_version === $r->integer('product_version'), 409);
        }
        $product = $item?->product_id ?? $r->integer('product_id');
        if (! $create || ! $product) {
            $r->validate(['name' => 'required|string|max:160', 'category_id' => 'required|integer|exists:categories,id', 'brand' => 'required|string|max:100', 'description' => 'required|string|max:1600']);
            $p = ['name' => $r->name, 'brand_id' => $identity('brands', $r->brand), 'primary_category_id' => $r->integer('category_id'), 'short_description' => $r->description, 'updated_at' => now()];
            if (! $product) {
                $product = DB::table('products')->insertGetId($p + ['slug' => Str::slug($r->name).'-'.Str::lower(Str::random(8)), 'created_at' => now(), 'status' => 'published']);
            } else {
                DB::table('products')->where('id', $product)->update($p + ['version' => $item->product_version + 1]);
            }
        }
        $v = ['manufacturer_id' => $identity('manufacturers', $r->manufacturer), 'option_label' => $r->option_label, 'revision' => $r->revision, 'model' => $r->model, 'manufacturer_sku' => $r->manufacturer_sku, 'updated_at' => now()];
        if ($create) {
            $id = DB::table('variants')->insertGetId($v + ['product_id' => $product, 'genzpc_sku' => 'GZ-'.Str::upper(Str::random(12)), 'created_at' => now()]);
            DB::table('stock_balances')->insert(['variant_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
        } else {
            $id = $item->id;
            DB::table('variants')->where('id', $id)->update($v + ['version' => $item->version + 1]);
        }
        $category = DB::table('products')->where('id', $product)->value('primary_category_id');
        $keys = json_decode(DB::table('categories')->where('id', $category)->value('attributes'), true);
        $spec = [];
        foreach ($keys as $i => $key) {
            $spec[$key] = $r->input('specs.'.$i) ?? 'Not provided';
        }
        DB::table('spec_versions')->insert(['variant_id' => $id, 'version' => ($item->latest ?? 0) + 1, 'editor_id' => $actor, 'specs' => json_encode($spec), 'created_at' => now(), 'updated_at' => now()]);
        Audit::record($actor, $create ? 'catalogue.create' : 'catalogue.edit', 'variant', $id);
    }
}
