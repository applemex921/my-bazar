<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Gives a shop from an earlier version the phone pictures and the Quick Links. A new shop gets them from the seeder. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['slide-1.webp', 'slide-2.webp', 'slide-3.webp', 'strip.webp'] as $image) {
            DB::table('banners')->where('image', 'images/banners/'.$image)->whereNull('phone_image')->update(['phone_image' => 'images/banners/phone-'.$image]);
        }
        // These two had another default for one day.
        DB::table('settings')->whereIn('key', ['phone_categories', 'phone_contacts'])->delete();
        if (DB::table('menu_items')->exists() && DB::table('menu_items')->where('location', 'phone')->doesntExist()) {
            foreach ([['Wishlists', '/my/wishlists'], ['Faqs', '/page/faq'], ['About Us', '/page/about-us']] as $sort => [$label, $url]) {
                DB::table('menu_items')->insert(['location' => 'phone', 'label' => $label, 'url' => $url, 'is_active' => true, 'sort' => $sort]);
            }
        }
    }

    public function down(): void
    {
        DB::table('menu_items')->where('location', 'phone')->delete();
    }
};
