<?php

namespace App\Support;

use App\Models\Banner;
use App\Models\BankAccount;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\CustomGateway;
use App\Models\Faq;
use App\Models\HomeSection;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PaymentMethod;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\Testimonial;
use App\Services\Payments\Custom;
use Illuminate\Validation\Rule;

/**
 * The simple admin lists (categories, banners and so on), described once: columns to show and fields to edit.
 */
class AdminResources
{
    public const POSITIONS = ['slider' => 'Main slider (930 × 372)', 'side' => 'Beside the slider (454 × 377)', 'strip' => 'Wide banner in the page (1404 × 365)'];

    public const LOCATIONS = ['main' => 'Main menu', 'phone' => 'Phone menu: Quick Links', 'information' => 'Footer: Information', 'shop_by' => 'Footer: Shop By', 'support' => 'Footer: Support', 'policy' => 'Footer: Consumer Policy'];

    public const SECTIONS = ['top_selling' => 'Top selling products', 'brands' => 'Brands', 'category' => 'Products of a category', 'combos' => 'Combo deals', 'banner' => 'Wide banner', 'just_for_you' => 'Just for you', 'testimonials' => 'Customer comments'];

    public static function get(string $key): array
    {
        $all = self::all();
        abort_unless(isset($all[$key]), 404);

        return $all[$key] + ['key' => $key];
    }

    private static function all(): array
    {
        $categories = fn () => Category::orderBy('name')->pluck('name', 'id')->all();
        $sort = ['sort', 'Order (small number first)', 'number', ['nullable', 'integer', 'between:0,9999']];
        $active = ['is_active', 'Show on the site', 'checkbox', []];
        $seo = [
            ['meta_title', 'SEO title', 'text', ['nullable', 'string', 'max:100']],
            ['meta_description', 'SEO description (70 to 165 letters)', 'textarea', ['nullable', 'string', 'max:300']],
            ['meta_keywords', 'Keywords, with commas between them', 'text', ['nullable', 'string', 'max:500']],
            ['focus_keyword', 'Main keyword (the SEO page checks where you use it)', 'text', ['nullable', 'string', 'max:100']],
            ['canonical_url', 'Canonical link (only when the same text is on another address)', 'text', ['nullable', 'url:https,http', 'max:500']],
            ['is_noindex', 'Hide this page from Google', 'checkbox', []],
        ];

        return [
            'categories' => [
                'permission' => 'catalog',
                'model' => Category::class, 'title' => 'Categories', 'single' => 'Category', 'icon' => 'layout-grid', 'search' => 'name', 'slug' => 'name',
                'columns' => ['image' => 'Image', 'name' => 'Name', 'parent.name' => 'Parent', 'is_featured' => 'Featured', 'is_active' => 'Shown', 'sort' => 'Order'],
                'with' => ['parent'],
                'fields' => [
                    ['name', 'Name', 'text', ['required', 'string', 'max:100']],
                    ['slug', 'Link name (empty = made from the name)', 'text', ['nullable', 'alpha_dash:ascii', 'max:100']],
                    ['parent_id', 'Parent category', 'select', ['nullable', 'exists:categories,id'], $categories],
                    ['image', 'Image', 'image', []],
                    ['description', 'Description', 'textarea', ['nullable', 'string', 'max:5000']],
                    ['is_featured', 'Show in Featured Categories', 'checkbox', []], $active, $sort, ...$seo,
                ],
            ],
            'brands' => [
                'permission' => 'catalog',
                'model' => Brand::class, 'title' => 'Brands', 'single' => 'Brand', 'icon' => 'badge-check', 'search' => 'name', 'slug' => 'name',
                'columns' => ['logo' => 'Logo', 'name' => 'Name', 'is_active' => 'Shown', 'sort' => 'Order'],
                'fields' => [
                    ['name', 'Name', 'text', ['required', 'string', 'max:100']],
                    ['slug', 'Link name (empty = made from the name)', 'text', ['nullable', 'alpha_dash:ascii', 'max:100']],
                    ['logo', 'Logo', 'image', []],
                    ['description', 'About the brand', 'textarea', ['nullable', 'string', 'max:5000']], $active, $sort, ...$seo,
                ],
            ],
            'banners' => [
                'permission' => 'website',
                'model' => Banner::class, 'title' => 'Banners', 'single' => 'Banner', 'icon' => 'image', 'search' => 'title',
                'columns' => ['image' => 'Image', 'title' => 'Title', 'position' => 'Place', 'is_active' => 'Shown', 'sort' => 'Order'],
                'fields' => [
                    ['title', 'Title (read by Google)', 'text', ['required', 'string', 'max:150']],
                    ['position', 'Place', 'select', ['required', Rule::in(array_keys(self::POSITIONS))], fn () => self::POSITIONS],
                    ['image', 'Image', 'image', ['required']],
                    ['phone_image', 'Image on phones (empty = the same one)', 'image', ['nullable']],
                    ['link', 'Link when clicked', 'text', ['nullable', 'string', 'max:250']], $active, $sort,
                ],
            ],
            'home-sections' => [
                'permission' => 'website',
                'model' => HomeSection::class, 'defaults' => ['on_phone' => true, 'on_computer' => true], 'title' => 'Home page sections', 'single' => 'Section', 'icon' => 'layout-list', 'search' => 'title',
                'columns' => ['title' => 'Title', 'type' => 'Kind', 'category.name' => 'Category', 'is_active' => 'Shown', 'sort' => 'Order'],
                'with' => ['category'],
                'fields' => [
                    ['title', 'Title', 'text', ['required', 'string', 'max:100']],
                    ['type', 'Kind', 'select', ['required', Rule::in(array_keys(self::SECTIONS))], fn () => self::SECTIONS],
                    ['category_id', 'Category (only for "Products of a category")', 'select', ['nullable', 'required_if:type,category', 'exists:categories,id'], $categories],
                    ['item_limit', 'How many items', 'number', ['required', 'integer', 'between:1,30']], $active,
                    ['on_phone', 'Show on phones', 'checkbox', []], ['on_computer', 'Show on computers', 'checkbox', []], $sort,
                ],
            ],
            'menu-items' => [
                'permission' => 'website',
                'model' => MenuItem::class, 'title' => 'Menus', 'single' => 'Menu item', 'icon' => 'menu', 'search' => 'label',
                'columns' => ['label' => 'Label', 'location' => 'Menu', 'category.name' => 'Category', 'url' => 'Link', 'is_active' => 'Shown', 'sort' => 'Order'],
                'with' => ['category'],
                'fields' => [
                    ['label', 'Label', 'text', ['required', 'string', 'max:60']],
                    ['location', 'Menu', 'select', ['required', Rule::in(array_keys(self::LOCATIONS))], fn () => self::LOCATIONS],
                    ['category_id', 'Category (its sub-categories become a drop-down)', 'select', ['nullable', 'exists:categories,id'], $categories],
                    ['url', 'Or a link, like /combos or https://...', 'text', ['nullable', 'string', 'max:250']], $active, $sort,
                ],
            ],
            'pages' => [
                'permission' => 'website',
                'model' => Page::class, 'title' => 'Pages', 'single' => 'Page', 'icon' => 'file-text', 'search' => 'title', 'slug' => 'title',
                'columns' => ['title' => 'Title', 'slug' => 'Link name', 'is_active' => 'Shown'],
                'fields' => [
                    ['title', 'Title', 'text', ['required', 'string', 'max:150']],
                    ['slug', 'Link name (empty = made from the title)', 'text', ['nullable', 'alpha_dash:ascii', 'max:100']],
                    ['content', 'Text', 'html', ['nullable', 'string', 'max:100000']], $active, ...$seo,
                ],
            ],
            'testimonials' => [
                'permission' => 'website',
                'model' => Testimonial::class, 'title' => 'Customer comments', 'single' => 'Comment', 'icon' => 'quote', 'search' => 'name',
                'columns' => ['avatar' => 'Photo', 'name' => 'Name', 'designation' => 'Work', 'rating' => 'Stars', 'is_active' => 'Shown', 'sort' => 'Order'],
                'fields' => [
                    ['name', 'Name', 'text', ['required', 'string', 'max:100']],
                    ['designation', 'Work', 'text', ['nullable', 'string', 'max:100']],
                    ['avatar', 'Photo', 'image', []],
                    ['body', 'Comment', 'textarea', ['required', 'string', 'max:1000']],
                    ['rating', 'Stars (1 to 5)', 'number', ['required', 'integer', 'between:1,5']], $active, $sort,
                ],
            ],
            'coupons' => [
                'permission' => 'coupons',
                'model' => Coupon::class, 'title' => 'Coupons', 'single' => 'Coupon', 'icon' => 'ticket-percent', 'search' => 'code', 'upper' => 'code', 'unique' => 'code',
                'columns' => ['title' => 'Title', 'code' => 'Code', 'type' => 'Kind', 'value' => 'Value', 'used' => 'Used', 'expires_at' => 'Ends', 'is_active' => 'Active'],
                'fields' => [
                    ['title', 'Title', 'text', ['required', 'string', 'max:100']],
                    ['code', 'Code', 'text', ['required', 'alpha_dash:ascii', 'max:40']],
                    ['type', 'Kind', 'select', ['required', 'in:percent,fixed'], fn () => ['percent' => 'Percent (%)', 'fixed' => 'Fixed amount (৳)']],
                    ['value', 'Value', 'number', ['required', 'numeric', 'gt:0', 'max:1000000']],
                    ['min_order', 'Smallest order (৳)', 'number', ['nullable', 'numeric', 'min:0']],
                    ['max_discount', 'Largest discount (৳, for percent)', 'number', ['nullable', 'numeric', 'min:0']],
                    ['usage_limit', 'Total uses allowed (empty = no limit)', 'number', ['nullable', 'integer', 'min:1']],
                    ['per_customer_limit', 'Uses per customer (empty = no limit)', 'number', ['nullable', 'integer', 'min:1']],
                    ['expires_at', 'Last day', 'date', ['nullable', 'date']], $active,
                ],
            ],
            'posts' => [
                'permission' => 'website',
                'model' => Post::class, 'title' => 'Articles', 'single' => 'Article', 'icon' => 'newspaper', 'search' => 'title', 'slug' => 'title',
                'columns' => ['image' => 'Image', 'title' => 'Title', 'created_at' => 'Date', 'is_active' => 'Shown'],
                'fields' => [
                    ['title', 'Title', 'text', ['required', 'string', 'max:150']],
                    ['slug', 'Link name (empty = made from the title)', 'text', ['nullable', 'alpha_dash:ascii', 'max:100']],
                    ['image', 'Image', 'image', []],
                    ['excerpt', 'Short text for the list', 'textarea', ['nullable', 'string', 'max:500']],
                    ['content', 'Text', 'html', ['nullable', 'string', 'max:100000']], $active, ...$seo,
                ],
            ],
            'faqs' => [
                'permission' => 'website',
                'model' => Faq::class, 'title' => 'Questions & answers', 'single' => 'Question', 'icon' => 'circle-help', 'search' => 'question',
                'columns' => ['question' => 'Question', 'is_active' => 'Shown', 'sort' => 'Order'],
                'fields' => [
                    ['question', 'Question', 'text', ['required', 'string', 'max:250']],
                    ['answer', 'Answer', 'textarea', ['required', 'string', 'max:3000']], $active, $sort,
                ],
            ],
            'redirects' => [
                'permission' => 'seo',
                'model' => Redirect::class, 'title' => 'Redirects', 'single' => 'Redirect', 'icon' => 'corner-down-right', 'search' => 'from_path', 'unique' => 'from_path',
                'columns' => ['from_path' => 'Old link', 'to_url' => 'New link', 'code' => 'Kind', 'hits' => 'Used', 'is_active' => 'On'],
                'defaults' => ['code' => 301],
                'fields' => [
                    ['from_path', 'Old link in your shop, like /old-honey', 'text', ['required', 'string', 'max:190', 'regex:~^/[^/\\\\\s?#][^\s?#]*$~']],
                    ['to_url', 'New link, like /products/honey or https://...', 'text', ['required', 'string', 'max:500', 'regex:~^(/(?![/\\\\])|https?://)\S*$~']],
                    ['code', 'Kind', 'select', ['required', 'in:301,302'], fn () => [301 => 'For good (301)', 302 => 'For now (302)']],
                    ['is_active', 'On', 'checkbox', []],
                ],
            ],
            'bank-accounts' => [
                'permission' => 'settings',
                'model' => BankAccount::class, 'title' => 'Bank accounts & cards', 'single' => 'Account or card', 'icon' => 'landmark', 'search' => 'bank_name',
                'note' => 'These are your own accounts and cards. Customers see them at checkout, send the money and upload the receipt. Never write a PIN, CVV or expiry date.',
                'columns' => ['logo' => 'Logo', 'bank_name' => 'Bank', 'account_name' => 'Name', 'number' => 'Number', 'kind' => 'Kind', 'is_active' => 'Shown', 'sort' => 'Order'],
                'defaults' => ['kind' => 'account'],
                'fields' => [
                    ['kind', 'Kind', 'select', ['required', Rule::in(array_keys(BankAccount::KINDS))], fn () => BankAccount::KINDS],
                    ['bank_name', 'Bank name, like Dutch-Bangla Bank', 'text', ['required', 'string', 'max:80']],
                    ['account_name', 'Name on the account or card', 'text', ['required', 'string', 'max:100']],
                    ['number', 'Account number or card number', 'text', ['required', 'string', 'max:40', 'regex:/^[0-9A-Za-z -]{5,40}$/']],
                    ['branch', 'Branch', 'text', ['nullable', 'string', 'max:100']],
                    ['routing', 'Routing number', 'text', ['nullable', 'string', 'max:30']],
                    ['note', 'Note for the customer', 'textarea', ['nullable', 'string', 'max:500']],
                    ['logo', 'Logo', 'image', []], $active, $sort,
                ],
            ],
            'custom-gateways' => [
                'permission' => 'settings',
                'model' => CustomGateway::class, 'title' => 'Other payment companies', 'single' => 'Payment company', 'icon' => 'credit-card', 'search' => 'name',
                'note' => 'Keep the API document of the company open. The names on the left side of the data must be exactly the ones from that document. On the right side you may use '.implode(' ', Custom::WORDS).'. Paths in an answer are written with dots, like data.payment_url. Try it with the test keys first and turn it on last.',
                'columns' => ['logo' => 'Logo', 'name' => 'Name', 'merchant_id' => 'Merchant ID', 'is_active' => 'On', 'sort' => 'Order'],
                'defaults' => [
                    'format' => 'json', 'check_method' => 'post', 'link_path' => 'payment_url', 'status_path' => 'status', 'status_value' => 'success', 'amount_path' => 'amount', 'reference_path' => 'order_id', 'transaction_path' => 'transaction_id', 'is_active' => false,
                    'body' => json_encode(['merchant_id' => '{merchant_id}', 'password' => '{password}', 'amount' => '{amount}', 'currency' => 'BDT', 'order_id' => '{reference}', 'customer_name' => '{name}', 'customer_phone' => '{phone}', 'customer_email' => '{email}', 'success_url' => '{return_url}', 'fail_url' => '{cancel_url}', 'cancel_url' => '{cancel_url}'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
                    'check_body' => json_encode(['merchant_id' => '{merchant_id}', 'password' => '{password}', 'order_id' => '{reference}'], JSON_PRETTY_PRINT),
                ],
                'fields' => [
                    ['name', 'Name at checkout', 'text', ['required', 'string', 'max:60']],
                    ['merchant_id', 'Merchant ID (or store ID, username, API key)', 'text', ['nullable', 'string', 'max:200']],
                    ['password', 'Password (or secret key)', 'secret', ['nullable', 'string', 'max:1000']],
                    ['api_url', 'Address that makes a payment', 'text', ['required', 'url:https', 'max:500']],
                    ['format', 'How to send the data', 'select', ['required', 'in:json,form'], fn () => ['json' => 'JSON', 'form' => 'Form data']],
                    ['body', 'Data to send there', 'json', ['required', 'json', 'max:5000']],
                    ['link_path', 'Where the payment link is in the answer', 'text', ['required', 'string', 'max:100']],
                    ['id_path', 'Where their payment ID is in the answer. If it only comes back in the address, write ?name', 'text', ['nullable', 'string', 'max:100']],
                    ['check_url', 'Address that tells if a payment was made', 'text', ['required', 'regex:~^https://\S+$~i', 'max:500']],
                    ['check_method', 'How to ask there', 'select', ['required', 'in:get,post'], fn () => ['post' => 'POST', 'get' => 'GET']],
                    ['check_body', 'Data to send there', 'json', ['nullable', 'json', 'max:5000']],
                    ['status_path', 'Where the state is in that answer', 'text', ['required', 'string', 'max:100']],
                    ['status_value', 'The word for a paid payment', 'text', ['required', 'string', 'max:100']],
                    ['amount_path', 'Where the paid amount is', 'text', ['required', 'string', 'max:100']],
                    ['reference_path', 'Where our {reference} comes back. Without it nobody can tell whose payment it is', 'text', ['required', 'string', 'max:100']],
                    ['transaction_path', 'Where their transaction number is', 'text', ['nullable', 'string', 'max:100']],
                    ['headers', 'Headers, one per line, like Authorization: Bearer {token}', 'textarea', ['nullable', 'string', 'max:2000']],
                    ['token_url', 'Address that gives a token (only if they have one)', 'text', ['nullable', 'url:https', 'max:500']],
                    ['token_body', 'Data to send for the token', 'json', ['nullable', 'json', 'max:5000']],
                    ['token_path', 'Where the token is in that answer', 'text', ['nullable', 'required_with:token_url', 'string', 'max:100']],
                    ['logo', 'Logo', 'image', []], ['is_active', 'Show at checkout', 'checkbox', []], $sort,
                ],
            ],
            'payment-methods' => [
                'permission' => 'settings',
                'model' => PaymentMethod::class, 'title' => 'More payment methods', 'single' => 'Payment method', 'icon' => 'wallet', 'search' => 'name',
                'columns' => ['logo' => 'Logo', 'name' => 'Name', 'number' => 'Number', 'kind' => 'Kind', 'is_active' => 'Shown', 'sort' => 'Order'],
                'fields' => [
                    ['name', 'Name, like Upay or CellFin', 'text', ['required', 'string', 'max:60']],
                    ['number', 'Number or account the customer sends money to', 'text', ['required', 'string', 'max:60']],
                    ['kind', 'Kind, like Personal, Merchant or Savings account', 'text', ['nullable', 'string', 'max:60']],
                    ['instructions', 'How to pay (each line becomes one step)', 'textarea', ['nullable', 'string', 'max:2000']],
                    ['logo', 'Logo', 'image', []], $active, $sort,
                ],
            ],
        ];
    }
}
