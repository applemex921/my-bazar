<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\HomeSection;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /** Name => [featured order or null, description, sub-categories] */
    private const CATEGORIES = [
        'Oil & Ghee' => [1, 'Mustard oil, coconut oil, olive oil and gawa ghee for daily cooking. Choose a small bottle to try or a large one for the whole family.', ['Cooking Oil', 'Coconut Oil', 'Olive Oil', 'Ghee', 'Mustard Oil', 'Cumin Seed Oil']],
        'Organic' => [2, 'Organic oils, powders and pantry food in one place, with the brand and pack size shown clearly on every product page.', []],
        'Gurr' => [3, 'Winter date gurr: patali, jhola and danadar. Order one kind, or save with a family pack or a winter combo pack.', []],
        'Honey' => [4, 'Sundarban, lychee flower, black seed and sidr honey in jars and handy sachets, along with honey nuts for a quick snack.', ['Raw Honey', 'Honey Sachet', 'Honey Nuts']],
        'Dates' => [5, 'Ajwa, sukkari, medjool and safawi dates in small and large packs, for iftar, for gifts and for every day of the year.', ['Ajwa', 'Medjool', 'Sukkari', 'Safawi']],
        'Spices' => [6, 'Single spices and ready masala mixes in jars that keep the smell in, from turmeric and chili to kala bhuna and shahi masala.', ['Powder Spice', 'Mixed Masala']],
        'Nuts & Seeds' => [7, 'Cashew, almond and seeds in packs from 250 grams to one kilogram, good for snacks, baking and breakfast bowls.', ['Nuts', 'Seeds']],
        'Beverage' => [8, 'Green tea, black tea and coffee for the morning and the afternoon, packed to keep the taste and the smell fresh.', ['Tea', 'Coffee']],
        'Rice' => [9, 'Red rice, black rice, chinigura rice and quinoa, for daily meals, for polao and for lighter dishes with more fibre.', []],
        'Flours & Lentils' => [10, 'Lentils, rice flour and jober chatu for daily cooking and for pitha, in clean one kilogram and half kilogram packs.', ['Flours', 'Lentils']],
        'Functional Food' => [11, 'Seeds, powders, vinegar and other food that people add to a balanced diet. Read the label on the pack before use.', []],
        'Certified' => [null, 'Products that the maker sells with an organic or quality mark. See the pack of each product for the exact certificate.', []],
        'Pickle' => [null, 'Mango, olive and garlic pickle in glass jars, for rice, khichuri and paratha, along with whole black olives.', []],
        'Cooking Essentials' => [null, 'The things every kitchen uses each day: oil, ghee, spices and lentils, gathered on one page to make shopping quick.', []],
    ];

    private const BRANDS = [
        'My Bazar' => 'Our own label for daily food: nuts, honey nuts, tea, coffee and black cumin seed oil, packed in simple sizes for the family.',
        'GreenLeaf' => 'GreenLeaf is a range of superfoods, teas, grains and olive oils. Every pack shows clearly what is inside, how much there is and how to keep it. The range is made for people who read labels and like simple food with few ingredients.',
        'Khejur Ghor' => 'Khejur Ghor brings dates and winter gurr together, from soft sukkari and dark ajwa to patali, jhola and danadar gurr. It is made for iftar, for pitha season and for gifts.',
        'Swad' => 'Swad is for the daily kitchen: mustard oil, gawa ghee, spices, lentils, rice and pickle. The packs are made to keep the smell and the taste inside until the last spoon.',
        'Moubon' => 'Moubon is all about honey: Sundarban, lychee flower, black seed and sidr, in bottles from 250 grams to one kilogram and in small sachets for travel.',
        'Coco Nature' => 'Coco Nature makes pantry food from coconut: milk, vinegar and sugar, for curries, for baking and for drinks.',
        'NutriPlus' => 'NutriPlus offers vinegar, MCT oil and other additions to a balanced diet. Please read the label and ask a doctor when you are not sure.',
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $categories = $this->categories();
            $brands = $this->brands();
            $this->products($categories, $brands);
            $this->home($categories);
            $this->menus($categories);
            $this->pages();
            $this->settings();
            $this->admin();
        });
    }

    private function categories(): array
    {
        $all = [];
        $sort = 0;
        foreach (self::CATEGORIES as $name => [$featured, $description, $children]) {
            $slug = Str::slug(str_replace('&', '', $name));
            $parent = Category::create([
                'name' => $name, 'slug' => $slug, 'description' => $description, 'meta_description' => Str::limit($description, 160, ''),
                'meta_title' => "{$name} price in Bangladesh | My Bazar",
                'image' => is_file(public_path("images/categories/{$slug}.webp")) ? "images/categories/{$slug}.webp" : null,
                'is_featured' => $featured !== null, 'is_active' => true, 'sort' => $featured ?? 50 + $sort++,
            ]);
            $all[$slug] = $parent;
            foreach ($children as $index => $child) {
                $text = "{$child} from our {$name} collection. Compare pack sizes, brands and prices, and order online with cash on delivery anywhere in Bangladesh.";
                $all[Str::slug($child)] = Category::create(['parent_id' => $parent->id, 'name' => $child, 'slug' => Str::slug($child), 'image' => $parent->image, 'description' => $text, 'meta_description' => Str::limit($text, 160, ''), 'is_active' => true, 'sort' => $index]);
            }
        }

        return $all;
    }

    private function brands(): array
    {
        $all = [];
        foreach (self::BRANDS as $name => $description) {
            $all[$name] = Brand::create(['name' => $name, 'slug' => Str::slug($name), 'logo' => 'images/brands/'.Str::slug($name).'.svg', 'description' => $description, 'meta_title' => "{$name} products and prices", 'meta_description' => Str::limit($description, 160, ''), 'is_active' => true, 'sort' => count($all)]);
        }

        return $all;
    }

    private function products(array $categories, array $brands): void
    {
        $rows = json_decode(file_get_contents(database_path('data/products.json')), true);
        $ids = [];
        foreach ($rows as $row) {
            $product = Product::create([
                'brand_id' => $brands[$row['brand']]->id,
                'name' => $row['name'],
                'slug' => $row['slug'],
                'sku' => 'MB-'.str_pad((string) (count($ids) + 1), 4, '0', STR_PAD_LEFT),
                'image' => $row['image'],
                'price' => $row['price'],
                'compare_price' => $row['compare_price'],
                'stock' => isset($row['parts']) ? 0 : 100,
                'flag' => $row['flag'],
                'short_description' => null,
                'description' => $row['description'],
                'is_combo' => isset($row['parts']),
                'free_delivery' => $row['free_delivery'],
                'is_top_selling' => $row['is_top_selling'],
                'is_suggested' => $row['is_suggested'],
                'sort' => $row['top'] ?: ($row['sug'] ? $row['sug'] : 10 + $row['sort']),
                'meta_title' => mb_strlen($row['name']) < 38 ? $row['name'].' price in Bangladesh' : Str::limit($row['name'], 65, ''),
                'meta_description' => Str::limit("Buy {$row['name']} from {$row['brand']} for ৳".number_format($row['price']).'. Cash on delivery and home delivery all over Bangladesh.', 160, ''),
            ]);
            $ids[$row['slug']] = $product->id;
            $product->categories()->sync(array_map(fn ($slug) => $categories[$slug]->id, $row['categories']));
            foreach ($row['images'] as $index => $path) {
                $product->images()->create(['path' => $path, 'sort' => $index]);
            }
        }
        foreach ($rows as $row) {
            foreach ($row['parts'] ?? [] as $slug => $quantity) {
                Product::find($ids[$row['slug']])->comboItems()->create(['product_id' => $ids[$slug], 'quantity' => $quantity]);
            }
        }
    }

    private function home(array $categories): void
    {
        foreach ([['Mustard oil offer', 'slider', 'slide-1.webp', '/collections/mustard-oil'], ['Pre-order winter gurr', 'slider', 'slide-2.webp', '/collections/gurr'], ['Good food for every day', 'slider', 'slide-3.webp', '/products'], ['Pre-order the best gurr of the season', 'side', 'side.webp', '/collections/gurr'], ['Swad food for the daily kitchen', 'strip', 'strip.webp', '/brand/swad']] as $index => [$title, $position, $image, $link]) {
            Banner::create(['title' => $title, 'position' => $position, 'image' => 'images/banners/'.$image, 'phone_image' => $position === 'side' ? null : 'images/banners/phone-'.$image, 'link' => $link, 'is_active' => true, 'sort' => $index]);
        }
        foreach ([['top_selling', 'Top Selling Products', null, 4], ['brands', 'Our Brands', null, 10], ['category', 'All Natural Honey', 'honey', 14], ['combos', 'Exclusive Combo Deals', null, 10], ['category', 'Premium Dates', 'dates', 12], ['banner', 'Wide banner', null, 1], ['category', 'Cooking Essentials', 'cooking-essentials', 12], ['category', 'Organic Certified', 'organic', 12], ['just_for_you', 'Just For You', null, 10], ['testimonials', 'Customer comments', null, 9]] as $index => [$type, $title, $category, $limit]) {
            HomeSection::create(['type' => $type, 'title' => $title, 'category_id' => $category ? $categories[$category]->id : null, 'item_limit' => $limit, 'is_active' => true, 'sort' => $index + 1]);
        }
        // Example comments that say so. Replace them with what your own customers write.
        foreach (['এটি একটি নমুনা মন্তব্য। অ্যাডমিন প্যানেলের "Customer comments" থেকে আপনার আসল কাস্টমারের মন্তব্য এখানে বসান। লম্বা মন্তব্য দিলে সেটি এভাবে কয়েক লাইনে দেখাবে।', 'This is a sample comment. Open "Customer comments" in the admin panel and put what your own customers say here.', 'এটি একটি নমুনা মন্তব্য।', 'নমুনা মন্তব্য: এখানে কাস্টমারের নিজের কথা লিখুন, সাথে নাম আর ছবি দিন।', 'Sample comment. Stars, name, work and photo can all be changed.'] as $index => $body) {
            Testimonial::create(['name' => 'Sample Customer '.($index + 1), 'designation' => 'Example', 'body' => $body, 'rating' => 5, 'is_active' => true, 'sort' => $index]);
        }
        Coupon::create(['title' => 'App First Order', 'code' => 'FIRST10', 'type' => 'percent', 'value' => 10, 'min_order' => 500, 'max_discount' => 200, 'per_customer_limit' => 1, 'expires_at' => now()->addYear()->startOfYear(), 'is_active' => true]);
    }

    private function menus(array $categories): void
    {
        $menus = [
            'main' => [['Offer Zone', '/offer-zone'], ['Combos', '/combos'], ['Honey', 'honey'], ['Oil & Ghee', 'oil-ghee'], ['Gurr', 'gurr'], ['Dates', 'dates'], ['Spices', 'spices'], ['Nuts & Seeds', 'nuts-seeds'], ['Beverage', 'beverage'], ['Rice', 'rice'], ['Flours & Lentils', 'flours-lentils'], ['Certified', 'certified'], ['Pickle', 'pickle'], ['Brands', '/brands']],
            'phone' => [['Wishlists', '/my/wishlists'], ['Faqs', '/page/faq'], ['About Us', '/page/about-us']],
            'information' => [['About us', '/page/about-us'], ['Contact us', '/page/contact-us'], ['Company Information', '/page/company-information'], ['Our Stories', '/page/our-stories'], ['Terms & Conditions', '/page/terms-conditions'], ['Privacy Policy', '/page/privacy-policy'], ['Careers', '/page/careers']],
            'shop_by' => [['Oil & Ghee', 'oil-ghee'], ['Honey', 'honey'], ['Dates', 'dates'], ['Spices', 'spices'], ['Nuts & Seeds', 'nuts-seeds'], ['Beverage', 'beverage'], ['Functional Foods', 'functional-food']],
            'support' => [['Support Center', '/page/support-center'], ['How to Order', '/page/how-to-order'], ['Order Tracking', '/track/order'], ['Payment', '/page/payment'], ['Shipping', '/page/shipping'], ['FAQ', '/page/faq']],
            'policy' => [['Happy Return', '/page/happy-return'], ['Refund Policy', '/page/refund-policy'], ['Exchange', '/page/exchange'], ['Cancellation', '/page/cancellation'], ['Pre-Order', '/page/pre-order'], ['Extra Discount', '/page/extra-discount']],
        ];
        foreach ($menus as $location => $items) {
            foreach ($items as $index => [$label, $target]) {
                $link = str_starts_with($target, '/');
                MenuItem::create(['location' => $location, 'label' => $label, 'url' => $link ? $target : null, 'category_id' => $link ? null : $categories[$target]->id, 'is_active' => true, 'sort' => $index]);
            }
        }
    }

    private function pages(): void
    {
        foreach (require database_path('data/pages.php') as $title => $content) {
            $plain = preg_replace('/\s+/', ' ', trim(strip_tags(str_replace('<', ' <', $content))));
            Page::create(['title' => $title, 'slug' => Str::slug(str_replace('&', '', $title)), 'content' => $content, 'is_active' => true, 'meta_title' => mb_strlen($title) < 18 ? "{$title} | My Bazar help" : $title, 'meta_description' => Str::limit($plain, 150, '')]);
        }
    }

    private function settings(): void
    {
        Setting::put([
            'site_name' => 'My Bazar',
            'logo' => 'images/logo.svg',
            'favicon' => 'images/favicon.svg',
            'about' => 'My Bazar is an e-commerce platform dedicated to providing safe and reliable food to every home.',
            'copyright' => 'Copyright © '.date('Y').' My Bazar',
            'color_main' => '#e88327',
            'color_dark' => '#06231e',
            'phone' => '+880 1XXX-XXXXXX',
            'email' => 'contact@example.com',
            'address' => 'Dhaka, Bangladesh',
            'facebook' => '#', 'twitter' => '#', 'instagram' => '#', 'play_store' => '#', 'app_store' => '#',
            'chat_title' => 'আসসালামু আলাইকুম, আমাদের দোকানে স্বাগতম।',
            'chat_text' => 'আপনাকে কিভাবে সহযোগিতা করতে পারি?',
            'home_district' => 'Dhaka', 'shipping_inside' => '70', 'shipping_outside' => '130', 'days_inside' => '2', 'days_outside' => '4',
            'order_prefix' => 'MB', 'low_stock' => '10', 'fraud_high_value' => '20000', 'referral_percent' => '1',
            'cod_enabled' => '1', 'bkash_enabled' => '1', 'online_enabled' => '1', 'bkash_type' => 'Personal',
            'seo_title' => 'My Bazar | Honey, Ghee, Dates, Gurr and Spices Online',
            'seo_description' => 'Buy honey, ghee, dates, gurr, spices, nuts and daily food online at My Bazar. Cash on delivery and home delivery all over Bangladesh.',
            'seo_image' => 'images/banners/share.jpg',
        ]);
    }

    private function admin(): void
    {
        $admin = new User(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'admin12345']);
        $admin->role = 'admin';
        $admin->save();
        Setting::put(['first_admin' => (string) $admin->id]);
    }
}
