<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Product;
use Illuminate\Database\Seeder;

/** Sample catalogue taken from the mockup. Marked is_sample until the real products are entered. */
class ShopSeeder extends Seeder
{
    public function run(): void
    {
        $ayar = Brand::firstOrCreate(['slug' => 'ayar'], [
            'name_fa' => 'عیار', 'country_fa' => 'ایران',
            'description' => 'شمش‌های تولید زر سیم عیار دماوند، با گواهی عیار.', 'sort' => 1,
        ]);

        $products = [
            // slug, name, metal, weight, purity, make, wage, fee, badge, stock
            ['ayar-silver-1kg-cast', 'شمش نقره ۱ کیلویی عیار', 'silver', 1000, 999.9, 'cast', 0.022, 0, 'پرفروش', 8],
            ['ayar-silver-500g-cast', 'شمش نقره ۵۰۰ گرمی عیار', 'silver', 500, 999.9, 'cast', 0.03, 0, null, 10],
            ['ayar-silver-250g-cast', 'شمش نقره ۲۵۰ گرمی عیار', 'silver', 250, 999.9, 'cast', 0.04, 0, null, 12],
            ['ayar-silver-100g-minted', 'شمش نقره ۱۰۰ گرمی عیار', 'silver', 100, 999.9, 'minted', 0.12, 300000, null, 20],
            ['ayar-silver-1oz-minted', 'شمش نقره ۱ اونسی عیار', 'silver', 31.1035, 999.9, 'minted', 0.15, 200000, null, 25],
            ['ayar-silver-shot-250g', 'ساچمه نقره ۹۹۹٫۹ — ۲۵۰ گرم', 'silver', 250, 999.9, 'shot', 0.02, 0, null, 15],
            ['ayar-gold-10g-minted', 'شمش طلای ۱۰ گرمی عیار', 'gold', 10, 995, 'minted', 0.03, 500000, 'طلا', 5],
            ['ayar-gold-5g-minted', 'شمش طلای ۵ گرمی عیار', 'gold', 5, 995, 'minted', 0.035, 400000, null, 5],
        ];

        foreach ($products as $i => [$slug, $name, $metal, $w, $purity, $make, $wage, $fee, $badge, $stock]) {
            Product::firstOrCreate(['slug' => $slug], [
                'name_fa' => $name, 'metal' => $metal, 'brand_id' => $ayar->id, 'weight_grams' => $w, 'purity' => $purity,
                'make' => $make, 'wage_pct' => $wage, 'fixed_fee' => $fee, 'badge_fa' => $badge, 'stock' => $stock,
                'is_sample' => true, 'sort' => $i + 1,
                'specs' => ['عیار' => (string) $purity, 'نوع ساخت' => Product::MAKES[$make], 'بسته‌بندی' => 'کارت پلمب با گواهی عیار'],
            ]);
        }
    }
}
