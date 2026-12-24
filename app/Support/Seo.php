<?php

namespace App\Support;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** What the head of a page tells search engines: first what the admin wrote, or else something made from the content. */
class Seo
{
    public const SHOP_TYPES = [
        'Store' => 'Shop', 'OnlineStore' => 'Online shop', 'GroceryStore' => 'Food and grocery shop', 'ClothingStore' => 'Clothing shop', 'ElectronicsStore' => 'Electronics shop',
        'HealthAndBeautyBusiness' => 'Health and beauty', 'HomeGoodsStore' => 'Home goods', 'FurnitureStore' => 'Furniture', 'JewelryStore' => 'Jewellery', 'BookStore' => 'Books', 'ToyStore' => 'Toys', 'MobilePhoneStore' => 'Mobile phones',
    ];

    public static function title(Model $model): string
    {
        if ($model->meta_title) {
            return $model->meta_title;
        }
        $kind = match (true) {
            $model instanceof Product => 'product',
            $model instanceof Category => 'category',
            $model instanceof Brand => 'brand',
            default => 'page',
        };

        return trim(strtr(setting("seo_title_{$kind}", '{name} | {shop}'), [
            '{name}' => self::name($model), '{shop}' => setting('site_name'), '{price}' => $model instanceof Product ? taka($model->price) : '',
        ]));
    }

    public static function description(Model $model): string
    {
        return $model->meta_description
            ?: Str::limit((string) preg_replace('/\s+/u', ' ', trim(html_entity_decode(strip_tags((string) ($model->short_description ?? $model->excerpt ?? null ?: $model->description ?? $model->content))))), 160);
    }

    public static function keywords(?Model $model): string
    {
        return (string) ($model?->meta_keywords ?: ($model?->focus_keyword ?: setting('seo_keywords')));
    }

    public static function name(Model $model): string
    {
        return (string) ($model->name ?? $model->title);
    }

    public static function image(Model $model): ?string
    {
        return $model->image ?? $model->logo ?? null;
    }

    /** The shop itself for schema.org, sent with every page. */
    public static function shop(): array
    {
        $links = array_filter([setting('facebook'), setting('twitter'), setting('instagram'), ...preg_split('/\s+/', (string) setting('biz_profiles'))], fn ($link) => preg_match('~^https?://~i', (string) $link));

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => setting('biz_type', 'Store'),
            '@id' => url('/').'#shop',
            'name' => setting('site_name'),
            'url' => url('/'),
            'logo' => image_url(setting('logo')),
            'image' => image_url(setting('seo_image', setting('logo'))),
            'description' => setting('seo_description'),
            'telephone' => setting('phone'),
            'email' => setting('email'),
            'address' => array_filter([
                '@type' => 'PostalAddress', 'streetAddress' => setting('biz_street', setting('address')), 'addressLocality' => setting('biz_city'), 'postalCode' => setting('biz_postcode'), 'addressCountry' => 'BD',
            ]),
            'geo' => setting('biz_lat') && setting('biz_lng') ? ['@type' => 'GeoCoordinates', 'latitude' => (float) setting('biz_lat'), 'longitude' => (float) setting('biz_lng')] : null,
            'openingHours' => setting('biz_hours') ? array_map('trim', explode(',', setting('biz_hours'))) : null,
            'priceRange' => setting('biz_price'),
            'sameAs' => array_values(array_unique($links)) ?: null,
        ]);
    }

    /** The home page also tells Google the name of the site and how its search works. */
    public static function website(): array
    {
        return [
            '@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => setting('site_name'), 'url' => url('/'), 'publisher' => ['@id' => url('/').'#shop'],
            'potentialAction' => ['@type' => 'SearchAction', 'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('search').'?q={search_term_string}'], 'query-input' => 'required name=search_term_string'],
        ];
    }

    /** @param  array<string, ?string>  $steps  name => address */
    public static function breadcrumbs(array $steps): array
    {
        $items = [];
        foreach (['Home' => route('home')] + $steps as $name => $address) {
            $items[] = ['@type' => 'ListItem', 'position' => count($items) + 1, 'name' => $name, 'item' => $address];
        }

        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    /** Safe inside a script tag. */
    public static function json(array $data): string
    {
        return json_encode($data, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
