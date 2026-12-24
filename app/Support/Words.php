<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

/**
 * Every fixed word on the shop pages, so the admin can change each one without touching a file.
 * The pages write them as __('...') and shop.js as t('...'); this class finds them there.
 */
class Words
{
    /** key => [name in the panel, files and folders under resources/views, or paths from the project root] */
    public const PAGES = [
        'all' => ['Top, menu, footer', ['layouts/shop.blade.php']],
        'home' => ['Home page', ['shop/home.blade.php']],
        'cards' => ['Product boxes', ['partials/card.blade.php', 'partials/combo-card.blade.php', 'partials/buy.blade.php', 'partials/price.blade.php', 'partials/stars.blade.php', 'partials/pager.blade.php', 'partials/suggest.blade.php']],
        'products' => ['Product lists', ['shop/listing.blade.php', 'shop/combos.blade.php', 'shop/brand.blade.php', 'shop/brands.blade.php', '/app/Http/Controllers/ShopController.php']],
        'product' => ['Product page', ['shop/product.blade.php']],
        'cart' => ['Cart', ['partials/cart-drawer.blade.php', '/app/Http/Controllers/CartController.php', '/app/Services/Cart.php']],
        'checkout' => ['Checkout', ['shop/checkout.blade.php', 'shop/confirmed.blade.php', 'shop/pay.blade.php', 'partials/order-review.blade.php', 'partials/order-items.blade.php', 'partials/place-fields.blade.php', '/app/Http/Controllers/CheckoutController.php', '/app/Http/Requests', '/app/Services/OrderService.php']],
        'track' => ['Order tracking', ['shop/track.blade.php']],
        'login' => ['Login and password', ['auth', 'partials/eye.blade.php', 'partials/google.blade.php', '/app/Http/Controllers/AuthController.php']],
        'account' => ['Customer account', ['layouts/account.blade.php', 'account', 'partials/locate.blade.php', 'partials/map.blade.php', '/app/Http/Controllers/AccountController.php', '/app/Http/Controllers/LocationController.php']],
        'other' => ['Articles, messages, errors', ['shop/blog.blade.php', 'shop/post.blade.php', 'shop/page.blade.php', 'errors', '/app/Http/Controllers/TrackController.php', '/public/js/shop.js']],
        'pdf' => ['Order PDF', ['pdf']],
    ];

    /** Words that come from a list and so are not written as __('...') anywhere. */
    private const LISTED = [
        'all' => ['Facebook', 'Twitter', 'Instagram', 'VISA', 'AMEX', 'bKash', 'COD'],
        'products' => ['PRE ORDER', 'New Arrival', 'Best Selling', 'Offered Items', 'Free Delivery', 'Default Sorting', 'Latest', 'Price: Low to High', 'Price: High to Low'],
        'checkout' => ['Bank account', 'Bank card', 'Cash On Delivery', 'Online Payment', 'bKash', 'Nagad', 'Rocket', 'Bank Transfer'],
        'track' => ['Order placed', 'Confirmed', 'Processing', 'Packed', 'Shipped', 'Out for delivery', 'Delivered', 'Cancelled', 'Returned'],
        'account' => ['Dashboard', 'My orders', 'Referral', "Wishlist's", 'Promo/ Coupon', 'Address', 'Payments', 'Product reviews', 'Support tickets', 'Manage profile', 'Manage Special Day', 'Change Password', 'Become an Agent', 'Open', 'Answered', 'Closed', 'Pending', 'Approved', 'Rejected', 'Unpaid', 'Needs checking', 'Partly paid', 'Paid', 'Refunded', 'Phone changed', 'Email changed'],
    ];

    /** Written in a box, this hides the word. An empty box means "as it was". */
    public const HIDE = '-';

    /** @return array<string, list<string>> page => its words; a word stands only under the first page that has it */
    public static function found(): array
    {
        $seen = [];
        $found = [];
        foreach (self::PAGES as $page => [, $places]) {
            $words = [];
            foreach ($places as $place) {
                $path = $place[0] === '/' ? base_path(ltrim($place, '/')) : resource_path('views/'.$place);
                foreach (is_dir($path) ? (glob($path.'/*.php') ?: []) : [$path] as $file) {
                    // Both quotes of PHP, and of JavaScript, with \' inside.
                    preg_match_all(str_ends_with($file, '.js') ? "/(?<![\\w.$])t\\('((?:[^'\\\\]|\\\\.)+)'/" : "/(?<!\\w)__\\('((?:[^'\\\\]|\\\\.)+)'/u", (string) file_get_contents($file), $matches);
                    array_push($words, ...array_map('stripslashes', $matches[1]));
                }
            }
            foreach (array_unique([...$words, ...self::LISTED[$page] ?? []]) as $word) {
                if (! isset($seen[$word])) {
                    $seen[$word] = true;
                    $found[$page][] = (string) $word;
                }
            }
        }

        return $found;
    }

    /** @return array<string, string> word => what the admin wrote for it */
    public static function changed(): array
    {
        try {
            $changed = json_decode((string) setting('words'), true);
        } catch (\Throwable $e) {
            // Before the first installation there is no table yet.
            Log::debug('Words: '.$e->getMessage());

            return [];
        }

        return is_array($changed) ? $changed : [];
    }

    /** @return array<string, string> the same, ready to show */
    public static function shown(): array
    {
        // Laravel shows the original for an empty translation, so a hidden word is an invisible character.
        return array_map(fn ($word) => $word === self::HIDE ? "\u{200B}" : $word, self::changed());
    }

    /** @return array<string, string> only the changed words that shop.js writes */
    public static function forScript(): array
    {
        if (! $shown = self::shown()) {
            return [];
        }
        $script = (string) file_get_contents(public_path('js/shop.js'));

        return array_filter($shown, fn ($word) => str_contains($script, "t('".addcslashes($word, "'")."'"), ARRAY_FILTER_USE_KEY);
    }
}
