<?php
namespace App\Services;

use App\Core\{Db, Settings};

final class Seeder
{
    /** Settings, shipping zones and currency rows — required for the shop to run. */
    public static function core(string $adminPath, string $storeName): void
    {
        $defaults = [
            'store_name' => $storeName,
            'store_tagline_fa' => 'خرید مطمئن، قیمت منصفانه، تحویل سریع',
            'store_tagline_en' => 'Trusted shopping, fair prices, fast delivery',
            'admin_path' => $adminPath,
            'default_lang' => 'fa',
            'default_currency' => 'AFN',
            'free_shipping_usd' => '100',
            'shipping_default_usd' => '4',
            'max_qty_per_item' => '10',
            'rates_sources' => 'aib,dab',
            // IMPORTANT: verify these two URLs in the admin panel (Exchange rates) — see README.
            'rates_aib_url' => 'https://aib.af/exchange-rates',
            'rates_dab_url' => 'https://dab.gov.af/exchange-rates',
            'rates_interval_min' => '60',
            'bank_instructions_fa' => 'پس از ثبت سفارش، مبلغ را به حساب فروشگاه انتقال دهید و رسید را به شماره واتساپ ما بفرستید.',
            'bank_instructions_en' => 'After placing the order, transfer the amount to the store account and send the receipt via WhatsApp.',
        ];
        foreach ($defaults as $k => $v) {
            Db::run('INSERT IGNORE INTO settings(`key`,`value`) VALUES(?,?)', [$k, $v]);
        }
        Settings::set('admin_path', $adminPath);

        $near = ['parwan', 'kapisa', 'logar', 'wardak', 'panjshir', 'laghman', 'nangarhar', 'bamyan'];
        foreach (array_keys(afghan_provinces()) as $p) {
            $fee = $p === 'kabul' ? 2 : (in_array($p, $near, true) ? 4 : 6);
            $eta = $p === 'kabul' ? 1 : (in_array($p, $near, true) ? 3 : 5);
            Db::run('INSERT IGNORE INTO shipping_zones(province, fee_usd, eta_days, is_active) VALUES(?,?,?,1)', [$p, $fee, $eta]);
        }

        // Starting values only (source = seed). The bank sync / admin panel replaces them.
        $rates = [
            // code, fa, en, buy, sell, enabled, ticker, locked, order
            ['AFN', 'افغانی', 'Afghani', 1, 1, 1, 0, 1, 0],
            ['USD', 'دالر امریکایی', 'US Dollar', 66.60, 66.90, 1, 1, 0, 1],
            ['EUR', 'یورو', 'Euro', 77.40, 78.00, 1, 1, 0, 2],
            ['GBP', 'پوند برتانیه', 'British Pound', 88.80, 89.60, 0, 1, 0, 3],
            ['PKR', 'کلدار پاکستانی', 'Pakistani Rupee', 0.236, 0.240, 0, 1, 0, 4],
            ['IRR', 'ریال ایران', 'Iranian Rial', 0.0015, 0.0017, 0, 1, 0, 5],
            ['INR', 'روپیه هند', 'Indian Rupee', 0.78, 0.80, 0, 1, 0, 6],
            ['AED', 'درهم امارات', 'UAE Dirham', 18.0, 18.3, 0, 1, 0, 7],
            ['SAR', 'ریال سعودی', 'Saudi Riyal', 17.6, 17.9, 0, 0, 0, 8],
            ['CNY', 'یوان چین', 'Chinese Yuan', 9.2, 9.4, 0, 0, 0, 9],
            ['TRY', 'لیر ترکیه', 'Turkish Lira', 1.5, 1.6, 0, 0, 0, 10],
        ];
        foreach ($rates as [$c, $fa, $en, $buy, $sell, $en_, $tk, $lk, $o]) {
            Db::run(
                'INSERT IGNORE INTO currency_rates(code,name_fa,name_en,afn_buy,afn_sell,source,is_enabled,show_in_ticker,is_locked,sort_order,fetched_at)
                 VALUES(?,?,?,?,?,?,?,?,?,?,NOW())',
                [$c, $fa, $en, $buy, $sell, $c === 'AFN' ? 'manual' : 'seed', $en_, $tk, $lk, $o]
            );
        }
    }

    public static function demo(): void
    {
        $cats = [
            ['electronics', 'الکترونیک', 'Electronics', 'phone'],
            ['fashion', 'مد و پوشاک', 'Fashion', 'shirt'],
            ['home-kitchen', 'خانه و آشپزخانه', 'Home & Kitchen', 'home'],
            ['beauty', 'زیبایی و مراقبت', 'Beauty & Care', 'sparkles'],
            ['sports', 'ورزش', 'Sports', 'ball'],
            ['kids', 'کودک و اسباب‌بازی', 'Kids & Toys', 'baby'],
        ];
        $catId = [];
        foreach ($cats as $i => [$slug, $fa, $en, $icon]) {
            $catId[$slug] = Db::insert('categories', ['slug' => $slug, 'name_fa' => $fa, 'name_en' => $en, 'icon' => $icon, 'sort_order' => $i]);
        }
        // cat, sku, slug, name_fa, name_en, short_fa, short_en, price, compare, stock, brand, featured, img
        $products = [
            ['electronics', 'EL-1001', 'wireless-anc-headphones', 'هدفون بی‌سیم نویزکنسلینگ', 'Wireless noise-cancelling headphones', 'صدای شفاف، ۳۰ ساعت شارژدهی و بلوتوث ۵.۳', 'Crisp sound, 30-hour battery and Bluetooth 5.3', 89, 119, 25, 'SoundPro', 1, 1],
            ['electronics', 'EL-1002', 'smartwatch-s5', 'ساعت هوشمند سری ۵', 'Smartwatch Series 5', 'نمایشگر AMOLED، ضدآب و ضربان‌سنج', 'AMOLED display, water resistant, heart-rate sensor', 59, 79, 18, 'Zenith', 1, 2],
            ['electronics', 'EL-1003', 'power-bank-20000', 'پاوربانک ۲۰٬۰۰۰ میلی‌آمپر', 'Power bank 20,000 mAh', 'شارژ سریع با دو خروجی USB و یک Type-C', 'Fast charging with dual USB and one Type-C port', 24, null, 60, 'VoltX', 0, 3],
            ['electronics', 'EL-1004', 'waterproof-speaker', 'اسپیکر بلوتوثی ضدآب', 'Waterproof Bluetooth speaker', 'صدای قدرتمند و مقاوم در برابر آب و گرد و غبار', 'Powerful sound, water and dust resistant', 32, 40, 30, 'SoundPro', 1, 4],
            ['fashion', 'FA-2001', 'mens-winter-jacket', 'کاپشن زمستانی مردانه', "Men's winter jacket", 'گرم و سبک با آستر پشمی و کلاه جداشدنی', 'Warm and light with fleece lining and detachable hood', 65, 85, 14, 'NordWear', 1, 5],
            ['fashion', 'FA-2002', 'womens-wool-shawl', 'شال پشمی زنانه', "Women's wool shawl", 'پشم نرم و رنگ‌های ماندگار، مناسب فصل سرد', 'Soft wool with long-lasting colours for cold days', 18, null, 40, 'Afghan Craft', 0, 6],
            ['fashion', 'FA-2003', 'lightweight-sneakers', 'کفش ورزشی سبک', 'Lightweight sneakers', 'کفی طبی و زیره ضدلغزش برای پیاده‌روی روزانه', 'Orthopaedic insole and anti-slip sole for daily walks', 42, 55, 22, 'StrideOne', 1, 7],
            ['home-kitchen', 'HK-3001', 'led-desk-lamp', 'چراغ مطالعه LED', 'LED desk lamp', 'سه حالت نور، بدون سوسو و محافظ چشم', 'Three light modes, flicker-free and eye-safe', 19, null, 35, 'Lumi', 0, 8],
            ['home-kitchen', 'HK-3002', 'cookware-set-7pc', 'ست قابلمه ۷ پارچه', '7-piece cookware set', 'استیل ضدزنگ با کف سه‌لایه، مناسب همه اجاق‌ها', 'Stainless steel with tri-ply base, works on all hobs', 79, 99, 10, 'ChefLine', 1, 9],
            ['home-kitchen', 'HK-3003', 'soft-double-blanket', 'پتوی نرم دو نفره', 'Soft double blanket', 'پارچه مخملی ضدحساسیت، سبک و گرم', 'Hypoallergenic velvet fabric, light and warm', 34, null, 20, 'HomeCosy', 0, 10],
            ['beauty', 'BT-4001', 'moisturizing-cream', 'کرم مرطوب‌کننده روزانه', 'Daily moisturizing cream', 'فرمول ملایم با ویتامین E برای انواع پوست', 'Gentle vitamin-E formula for all skin types', 12, 15, 50, 'DermaCare', 0, 11],
            ['beauty', 'BT-4002', 'mens-perfume-100ml', 'عطر مردانه ۱۰۰ میلی‌لیتر', "Men's perfume 100 ml", 'رایحه چوبی و ماندگاری بالا', 'Woody scent with long-lasting wear', 28, null, 26, 'Oud & Co', 1, 12],
            ['sports', 'SP-5001', 'adjustable-dumbbells', 'ست دمبل قابل تنظیم', 'Adjustable dumbbell set', 'وزنه‌های قابل تنظیم از ۲ تا ۲۰ کیلوگرم', 'Adjustable weights from 2 to 20 kg', 54, 69, 12, 'IronFit', 0, 13],
            ['sports', 'SP-5002', 'training-football', 'توپ فوتبال تمرینی', 'Training football', 'دوخت مستحکم و مناسب زمین چمن و خاکی', 'Durable stitching for grass and dirt pitches', 15, null, 45, 'Goal', 0, 14],
            ['kids', 'KD-6001', 'building-blocks-500', 'ست ساختنی ۵۰۰ تکه', '500-piece building blocks', 'تقویت خلاقیت کودکان، مناسب ۵ سال به بالا', 'Boosts creativity, suitable for ages 5+', 21, 27, 32, 'BrickJoy', 1, 15],
        ];
        foreach ($products as [$cat, $sku, $slug, $fa, $en, $sfa, $sen, $price, $cmp, $stock, $brand, $feat, $img]) {
            $id = Db::insert('products', [
                'category_id' => $catId[$cat], 'sku' => $sku, 'slug' => $slug, 'name_fa' => $fa, 'name_en' => $en,
                'short_fa' => $sfa, 'short_en' => $sen,
                'desc_fa' => $sfa . ".\n\nضمانت اصالت کالا و امکان بازگشت تا ۷ روز در صورت وجود مشکل.",
                'desc_en' => $sen . ".\n\nGenuine product guarantee and 7-day returns if there is a problem.",
                'brand' => $brand, 'price_usd' => $price, 'compare_usd' => $cmp, 'stock' => $stock,
                'is_featured' => $feat, 'sold' => random_int(3, 90), 'views' => random_int(40, 900),
            ]);
            Db::insert('product_images', ['product_id' => $id, 'path' => "products/seed-$img.svg", 'sort_order' => 0]);
        }
        Db::insert('coupons', ['code' => 'WELCOME10', 'type' => 'percent', 'value' => 10, 'min_order_usd' => 20, 'max_uses' => 500]);
    }
}
