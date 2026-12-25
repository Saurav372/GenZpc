<?php

namespace Database\Seeders;

use App\Catalogue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CatalogueDemoSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless((app()->environment(['local', 'testing']) && DB::getDriverName() === 'sqlite') || (app()->runningUnitTests() && app()->runningInConsole() && DB::connection()->getDatabaseName() === 'genzpc_c1_test'), 403);
        if (DB::table('products')->exists()) {
            return;
        }
        DB::transaction(function () {
            $groups = ['Graphics cards' => ['Memory (GB)', 'Memory type', 'Interface'], 'Processors' => ['Cores', 'Threads', 'Socket'], 'Motherboards' => ['Socket', 'Form factor', 'Memory type'], 'Memory' => ['Capacity (GB)', 'Speed (MT/s)', 'Type'], 'Storage' => ['Capacity (GB)', 'Interface', 'Form factor'], 'Cooling' => ['Fan size (mm)', 'Type', 'Colour'], 'Power supplies' => ['Output (W)', 'Rating'], 'Cases' => ['Form factor', 'Colour']];
            $cats = [];
            foreach ($groups as $name => $attrs) {
                $cats[] = DB::table('categories')->insertGetId(['name' => $name, 'slug' => Str::slug($name), 'attributes' => json_encode($attrs)]);
            }
            $samples = [
                [0, 'ZOTAC', 'GeForce RTX 5070 Solid OC', '12 GB', 63990, 68990, 0, 18, [12, 'GDDR7', 'PCIe 5.0'], 'Triple-fan cooling and fast GDDR7 memory for high-refresh 1440p gaming.'],
                [1, 'AMD', 'Ryzen 7 7800X3D', '8 cores', 36990, 41990, 1, 6, [8, 16, 'AM5'], 'A gaming processor with 3D V-Cache for smooth frame times on the AM5 platform.'],
                [2, 'MSI', 'MAG B650 Tomahawk WiFi', 'ATX', 19990, 22490, 2, 15, ['AM5', 'ATX', 'DDR5'], 'An AM5 board with integrated Wi-Fi, reinforced expansion slots and DDR5 support.'],
                [3, 'G.Skill', 'Trident Z5 RGB DDR5', '32 GB', 10490, 12990, 3, 8, [32, 6000, 'DDR5'], 'A matched pair of RGB memory modules with black aluminium heat spreaders.'],
                [4, 'Samsung', '990 PRO NVMe SSD', '1 TB', 9990, 12490, 4, 14, [1000, 'PCIe 4.0', 'M.2 2280'], 'Fast solid-state storage for game libraries and large creative projects.'],
                [5, 'DeepCool', 'AK620 Digital White', 'White', 6690, 7490, 5, 0, [120, 'Air', 'White'], 'Dual-tower cooling with two fans for an all-white desktop.'],
                [0, 'Gigabyte', 'GeForce RTX 5060 Aero', '8 GB', 33990, 35990, 6, 7, [8, 'GDDR7', 'PCIe 5.0'], 'A compact white graphics card for efficient 1080p gaming.'],
                [1, 'Intel', 'Core i5-14600K', '14 cores', 23990, 26990, 7, 17, [14, 20, 'LGA1700'], 'Hybrid performance and efficiency cores for gaming and everyday multitasking.'],
                [1, 'AMD', 'Ryzen 9 9900X', '12 cores', 39990, 46990, 8, 11, [12, 24, 'AM5'], 'A high-core-count processor for streaming and creative work.'],
                [3, 'Corsair', 'Vengeance RGB DDR5', '32 GB', 11590, 12990, 9, 18, [32, 6400, 'DDR5'], 'White heat spreaders and addressable lighting on a dual-channel kit.'],
                [4, 'WD', 'Blue SN580 NVMe', '1 TB', 6290, 7590, 10, 8, [1000, 'PCIe 4.0', 'M.2 2280'], 'A low-power drive for your next desktop upgrade.'],
                [2, 'ASUS', 'ROG Strix B650E-F', 'ATX', 24990, 27590, 11, 21, ['AM5', 'ATX', 'DDR5'], 'An ATX gaming board with PCIe 5.0 expansion and Wi-Fi.'],
                [4, 'Samsung', '990 PRO NVMe SSD', '2 TB', 17990, 20990, 4, 0, [2000, 'PCIe 4.0', 'M.2 2280'], ''],
                [5, 'DeepCool', 'AK620 Digital', 'White RGB', 7190, 7990, 5, 9, [120, 'Air', 'White'], 'Twin fans and a bright white finish for a coordinated build.'],
                [2, 'GenZpc', 'Studio Z790', 'ATX', 18490, 18490, 2, 6, ['LGA1700', 'ATX', 'DDR5'], 'Sample Intel platform.'],
                [6, 'GenZpc', 'Flux 850', 'Modular', 8490, 8490, 'power', 10, [850, 'Gold'], 'Sample modular power supply.'],
                [6, 'GenZpc', 'Flux 650', 'Modular', 5990, 5990, 'power', 10, [650, 'Bronze'], 'Sample compact power supply.'],
                [7, 'GenZpc', 'Frame 01', 'Graphite', 6490, 6490, 'case', 8, ['ATX', 'Black'], 'Tempered glass mid tower.'],
                [7, 'GenZpc', 'Frame 01', 'Frost', 6990, 6990, 'frost', 7, ['ATX', 'White'], 'Tempered glass mid tower.']];
            $products = [];
            foreach ($samples as $i => [$group,$brand,$name,$option,$price,$regular,$img,$qty,$spec,$desc]) {
                foreach (['brands', 'manufacturers'] as $table) {
                    DB::table($table)->insertOrIgnore(['name' => $brand]);
                }
                $products[$name] ??= DB::table('products')->insertGetId(['brand_id' => DB::table('brands')->where('name', $brand)->value('id'), 'name' => $name, 'slug' => Str::slug($name), 'primary_category_id' => $cats[$group], 'short_description' => $desc, 'status' => 'published']);
                $id = DB::table('variants')->insertGetId(['product_id' => $products[$name], 'manufacturer_id' => DB::table('manufacturers')->where('name', $brand)->value('id'), 'genzpc_sku' => 'DEMO-'.(1001 + $i), 'option_label' => $option, 'regular' => $regular * 100, 'sale' => $price * 100, 'mrp' => $regular * 100, 'gst' => 18, 'status' => 'published', 'image' => is_int($img) ? "part-$img.webp" : "part-$img.svg"]);
                DB::table('stock_balances')->insert(['variant_id' => $id, 'physical' => $qty]);
                DB::table('spec_versions')->insert(['variant_id' => $id, 'version' => 1, 'specs' => json_encode(array_combine(array_values($groups)[$group], $spec))]);
            }
            DB::table('catalogue_settings')->update(['low_threshold' => 5]);
            $cat = app(Catalogue::class);
            foreach ($cat->query()->get() as $row) {
                $cat->refreshAlert($row, DB::table('catalogue_settings')->first());
            }
        });
    }
}
