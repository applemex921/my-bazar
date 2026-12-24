<?php

namespace App\Support;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Post;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Settings and menus that every page needs, cached until an admin changes them.
 */
class Storefront
{
    private static ?array $settings = null;

    private static ?Collection $menus = null;

    private static ?bool $hasPosts = null;

    public static function settings(): array
    {
        return self::$settings ??= Cache::rememberForever('shop.settings', fn () => Setting::pluck('value', 'key')->all());
    }

    public static function menu(string $location): Collection
    {
        self::$menus ??= MenuItem::with('category.children')->where('is_active', true)->orderBy('sort')->orderBy('id')->get()->groupBy('location');

        $items = self::$menus->get($location, collect());
        // The first article brings its own link into the footer.
        if ($location === 'information' && (self::$hasPosts ??= Post::active()->exists()) && ! $items->contains(fn ($item) => str_contains((string) $item->url, '/blog'))) {
            return $items->concat([new MenuItem(['label' => 'Articles', 'url' => '/blog'])]);
        }

        return $items;
    }

    public static function featuredCategories(): Collection
    {
        return Category::where('is_featured', true)->where('is_active', true)->orderBy('sort')->get();
    }

    public static function flush(): void
    {
        self::$settings = null;
        self::$menus = null;
        self::$hasPosts = null;
        Cache::forget('shop.settings');
    }
}
