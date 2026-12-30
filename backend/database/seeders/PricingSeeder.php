<?php

namespace Database\Seeders;

use App\Models\Instrument;
use App\Models\PriceSource;
use App\Models\PricingSetting;
use Illuminate\Database\Seeder;

class PricingSeeder extends Seeder
{
    public function run(): void
    {
        $instruments = [
            // slug, name, tag, group, unit, decimals, purity, ticker, calculator
            ['silver-999-9', 'نقره ۹۹۹٫۹', 'آب‌شده', 'silver', 'irt', 0, 999.9, true, true],
            ['silver-995', 'نقره ۹۹۵', 'آب‌شده', 'silver', 'irt', 0, 995, false, true],
            ['silver-990', 'نقره ۹۹۰', 'آب‌شده', 'silver', 'irt', 0, 990, false, true],
            ['silver-925', 'نقره ۹۲۵', 'استرلینگ', 'silver', 'irt', 0, 925, false, true],
            ['silver-buy-925', 'خرید آب‌شده ۹۲۵', 'خرید', 'silver', 'irt', 0, 925, false, false],
            ['silver-buy-scrap', 'خرید نقرهٔ متفرقه', 'خرید', 'silver', 'irt', 0, null, false, false],

            ['gold-18', 'طلای ۱۸ عیار', 'گرم', 'gold', 'irt', 0, 750, true, true],
            ['gold-24', 'طلای ۲۴ عیار', 'گرم', 'gold', 'irt', 0, 999.9, false, true],
            ['gold-mesghal', 'مثقال طلا', 'آب‌شده', 'gold', 'irt', 0, 705, false, false],
            ['coin-emami', 'سکهٔ امامی', 'سکه', 'coin', 'irt', 0, null, false, false],
            ['coin-bahar', 'سکهٔ بهار آزادی', 'سکه', 'coin', 'irt', 0, null, true, false],
            ['coin-nim', 'نیم‌سکه', 'سکه', 'coin', 'irt', 0, null, true, false],
            ['coin-rob', 'ربع‌سکه', 'سکه', 'coin', 'irt', 0, null, false, false],
            ['coin-gerami', 'سکهٔ گرمی', 'سکه', 'coin', 'irt', 0, null, true, false],
            ['parsian-200', 'پارسیان ۲۰۰ سوت', 'پارسیان', 'coin', 'irt', 0, null, true, false],
            ['parsian-500', 'پارسیان ۵۰۰ سوت', 'پارسیان', 'coin', 'irt', 0, null, true, false],

            ['xau-usd', 'اونس طلا', 'دلار', 'global', 'usd', 2, null, true, false],
            ['xag-usd', 'اونس نقره', 'دلار', 'global', 'usd', 2, null, true, false],
            ['silver-gram-global', 'گرم نقرهٔ جهانی', 'تومان', 'global', 'irt', 0, null, false, false],
            ['gold-gram-global', 'گرم طلای جهانی', 'تومان', 'global', 'irt', 0, null, false, false],
            ['silver-kilo-usd', 'کیلو نقرهٔ جهانی', 'دلار', 'global', 'usd', 0, null, false, false],
            ['gold-silver-ratio', 'نسبت طلا به نقره', 'نسبت', 'global', 'ratio', 1, null, true, false],

            ['silver-havaleh', 'گرم حوالهٔ نقره', 'حواله', 'havaleh', 'irt', 0, null, false, false],
            ['silver-havaleh-kilo', 'کیلو حوالهٔ نقره', 'حواله', 'havaleh', 'irt', 0, null, false, false],

            ['silver-shot', 'ساچمه ۹۹۹٫۹', 'ساچمه', 'shot', 'irt', 0, 999.9, false, false],
            ['silver-raw', 'نقرهٔ خام', 'خام', 'shot', 'irt', 0, null, false, false],

            ['usdt', 'تتر', 'نوبیتکس', 'fx', 'irt', 0, null, true, false],
            ['usd', 'دلار آزاد', 'ارز', 'fx', 'irt', 0, null, true, false],
            ['euro', 'یورو', 'ارز', 'fx', 'irt', 0, null, true, false],
            ['gbp', 'پوند', 'ارز', 'fx', 'irt', 0, null, true, false],
            ['aed', 'درهم امارات', 'ارز', 'fx', 'irt', 0, null, true, false],
            ['try', 'لیر ترکیه', 'ارز', 'fx', 'irt', 0, null, true, false],
            ['cny', 'یوان چین', 'ارز', 'fx', 'irt', 0, null, true, false],

            ['btc', 'بیت‌کوین', 'رمزارز', 'crypto', 'irt', 0, null, false, false],
            ['eth', 'اتریوم', 'رمزارز', 'crypto', 'irt', 0, null, true, false],
        ];

        foreach ($instruments as $i => [$slug, $name, $tag, $group, $unit, $dec, $purity, $ticker, $calc]) {
            Instrument::updateOrCreate(['slug' => $slug], [
                'name_fa' => $name, 'tag_fa' => $tag, 'group' => $group, 'unit' => $unit,
                'decimals' => $dec, 'purity' => $purity, 'sort' => $i + 1,
                'in_ticker' => $ticker, 'in_calculator' => $calc,
            ]);
        }

        $sources = [
            // key, name, priority, enabled, via relay, interval, stale after
            ['gold_api', 'gold-api.com (اونس، بدون کلید)', 1, true, true, 20, 180],
            ['nobitex', 'نوبیتکس (تتر)', 1, true, false, 15, 180],
            ['pricedb', 'PriceDB / priceto.day (tgju)', 5, true, false, 300, 3 * 3600],
            ['metalpriceapi', 'MetalpriceAPI (کلید لازم)', 3, false, true, 600, 3600],
            ['goldapi_io', 'GoldAPI.io (کلید لازم)', 4, false, true, 600, 3600],
            ['nerkh', 'nerkh.io (طلا، سکه، ارز و رمزارز)', 2, true, false, 60, 900],
        ];

        foreach ($sources as [$key, $name, $prio, $on, $relay, $interval, $stale]) {
            PriceSource::firstOrCreate(['key' => $key], [
                'name' => $name, 'priority' => $prio, 'is_enabled' => $on, 'via_relay' => $relay,
                'interval_seconds' => $interval, 'stale_after_seconds' => $stale,
            ]);
        }

        $settings = [
            // key, value, label, help, group
            ['bubble.silver-999-9', 0.0, 'حباب نقرهٔ ۹۹۹٫۹', 'b در فرمول: گرم جهانی × عیار × (۱ + b). مثلاً ۰٫۰۲ یعنی ۲٪ بالاتر از جهانی.', 'silver'],
            ['adj.silver-995', 0.0, 'تعدیل نقرهٔ ۹۹۵', 'به حباب ۹۹۹٫۹ اضافه می‌شود. منفی یعنی ارزان‌تر.', 'silver'],
            ['adj.silver-990', 0.0, 'تعدیل نقرهٔ ۹۹۰', 'به حباب ۹۹۹٫۹ اضافه می‌شود.', 'silver'],
            ['adj.silver-925', 0.0, 'تعدیل نقرهٔ ۹۲۵', 'به حباب ۹۹۹٫۹ اضافه می‌شود.', 'silver'],
            ['adj.silver-shot', 0.01, 'اختلاف ساچمه با ۹۹۹٫۹', 'ساچمه = نقرهٔ ۹۹۹٫۹ × (۱ + این عدد)', 'silver'],
            ['adj.silver-raw', -0.04, 'اختلاف نقرهٔ خام با ۹۹۹٫۹', 'نقرهٔ خام = نقرهٔ ۹۹۹٫۹ × (۱ + این عدد)', 'silver'],
            ['bubble.silver-havaleh', 0.008, 'حباب حوالهٔ نقره', 'حواله = گرم جهانی × (۱ + این عدد)', 'silver'],
            ['spread.silver-buy-925', 0.04, 'اسپرد خرید آب‌شدهٔ ۹۲۵', 'قیمت خرید از مشتری = قیمت ۹۲۵ × (۱ − اسپرد)', 'spread'],
            ['spread.silver-buy-scrap', 0.11, 'اسپرد خرید نقرهٔ متفرقه', 'قیمت خرید از مشتری = قیمت ۹۲۵ × (۱ − اسپرد)', 'spread'],
            ['bubble.gold-18', 0.0, 'حباب طلای ۱۸ (فقط وقتی منبع ایرانی قطع است)', 'طلای ۱۸ = گرم طلای جهانی × ۰٫۷۵ × (۱ + b)', 'gold'],
            ['round.silver', 100, 'گرد کردن قیمت نقره (تومان)', 'قیمت هر گرم نقره به این مضرب گرد می‌شود.', 'rounding'],
            ['round.gold', 1000, 'گرد کردن قیمت طلا (تومان)', 'قیمت هر گرم طلا به این مضرب گرد می‌شود.', 'rounding'],
            ['round.calculator', 1000, 'گرد کردن ماشین‌حساب (تومان)', 'نتیجهٔ ماشین‌حساب به این مضرب گرد می‌شود.', 'rounding'],
            ['round.product', 1000, 'گرد کردن قیمت محصول (تومان)', 'قیمت هر شمش به این مضرب گرد می‌شود.', 'rounding'],
            ['lock.ttl_seconds', 300, 'مدت قفل قیمت سبد (ثانیه)', 'قیمت سبد مشتری در مرحلهٔ پرداخت این مدت ثابت می‌ماند.', 'shop'],
            ['lock.max_move', 0.02, 'حداکثر تغییر بازار در مدت قفل', 'اگر نرخ پایه در مدت قفل بیشتر از این نسبت جابه‌جا شود، قیمت جدید به مشتری نشان داده می‌شود.', 'shop'],
            ['order.pending_minutes', 30, 'مهلت پرداخت سفارش (دقیقه)', 'سفارش پرداخت‌نشده بعد از این مدت لغو و موجودی برگردانده می‌شود.', 'shop'],
            ['source.max_deviation', 0.03, 'حداکثر اختلاف مجاز منابع', 'منبعی که بیشتر از این نسبت با میانهٔ بقیه فاصله دارد کنار گذاشته می‌شود.', 'sources'],
        ];

        foreach ($settings as $i => [$key, $value, $label, $help, $group]) {
            PricingSetting::firstOrCreate(['key' => $key], [
                'value' => $value, 'label_fa' => $label, 'help_fa' => $help, 'group' => $group, 'sort' => $i + 1,
            ]);
        }
    }
}
