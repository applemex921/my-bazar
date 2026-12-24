<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Services\IndexNow;

/** The files that search engines and shopping channels read. */
class SeoController extends Controller
{
    public function sitemap()
    {
        return response()->view('shop.sitemap', ['urls' => self::links()])->header('Content-Type', 'application/xml');
    }

    /** @return \Illuminate\Support\Collection<int, array{url: string, date: ?string, images: list<string>}> every page Google may show */
    public static function links(): \Illuminate\Support\Collection
    {
        $pictures = (bool) setting('sitemap_images', '1');
        $row = fn ($model, array $images = []) => ['url' => $model->url(), 'date' => $model->updated_at?->toDateString(), 'images' => array_map(image_url(...), $images)];
        $visible = fn (string $class) => $class::query()->where('is_active', true)->where('is_noindex', false)->whereNull('canonical_url');
        $posts = $visible(Post::class)->latest('id')->get();

        return collect([route('home'), route('offers'), route('combos'), route('brands'), ...($posts->isEmpty() ? [] : [route('blog')])])
            ->map(fn ($url) => ['url' => $url, 'date' => null, 'images' => []])
            ->concat($visible(Category::class)->get()->map(fn ($model) => $row($model)))
            ->concat($visible(Brand::class)->get()->map(fn ($model) => $row($model)))
            ->concat($visible(Page::class)->get()->map(fn ($model) => $row($model)))
            ->concat($posts->map(fn ($model) => $row($model)))
            ->concat($visible(Product::class)->with('images')->get()->map(fn ($model) => $row($model, $pictures ? array_filter([$model->image, ...$model->images->pluck('path')]) : [])));
    }

    public function robots()
    {
        $lines = setting('seo_noindex')
            ? ['User-agent: *', 'Disallow: /']
            : ['User-agent: *', 'Disallow: /admin', 'Disallow: /checkout', 'Disallow: /home', 'Disallow: /my/', 'Disallow: /order/', ...array_filter(preg_split('/\R/', (string) setting('robots_extra')), fn ($line) => trim($line) !== ''), '', 'Sitemap: '.route('sitemap')];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain');
    }

    /** Products in the form that Google Merchant Center and the Facebook shop read. */
    public function feed()
    {
        $products = Product::active()->where('is_noindex', false)->with(['brand:id,name', 'categories:id,name', 'comboItems.product'])->orderBy('id')->get();

        return response()->view('shop.feed', compact('products'))->header('Content-Type', 'application/xml');
    }

    /** IndexNow opens this file to see that the site is really ours. */
    public function indexKey(string $key)
    {
        abort_unless(hash_equals(IndexNow::key(), $key), 404);

        return response($key)->header('Content-Type', 'text/plain');
    }
}
