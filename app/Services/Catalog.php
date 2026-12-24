<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Lists products with the sidebar filters, and works out which filters to offer.
 */
class Catalog
{
    public const SORTS = [
        '' => 'Default Sorting',
        'latest' => 'Latest',
        'price_low' => 'Price: Low to High',
        'price_high' => 'Price: High to Low',
        'popular' => 'Best Selling',
        'name' => 'Name: A to Z',
    ];

    public const PER_PAGE = [16, 24, 32, 48];

    /** @return array{products: LengthAwarePaginator, facets: array, picked: array} */
    public function listing(Request $request, Builder $base, ?Category $category = null): array
    {
        $base->where('products.is_active', true);
        $picked = $this->picked($request);
        $ids = (clone $base)->select('products.id');

        $facets = [
            'max' => (int) ceil((float) (clone $base)->max('price')),
            'has_combos' => (clone $base)->where('is_combo', true)->exists(),
            'categories' => $category
                ? $category->children()->whereHas('products', fn ($q) => $q->whereIn('products.id', $ids))->get()
                : collect(),
            'brands' => Brand::whereIn('id', (clone $base)->select('brand_id'))->orderBy('name')->get(['id', 'name']),
            'flags' => (clone $base)->whereNotNull('flag')->distinct()->orderBy('flag')->pluck('flag'),
        ];

        $query = $base->with('comboItems.product')
            ->when($picked['show'] === 'products', fn ($q) => $q->where('is_combo', false))
            ->when($picked['show'] === 'combos', fn ($q) => $q->where('is_combo', true))
            ->when($picked['min'] !== null, fn ($q) => $q->where('price', '>=', $picked['min']))
            ->when($picked['max'] !== null, fn ($q) => $q->where('price', '<=', $picked['max']))
            ->when($picked['category'], fn ($q, $ids) => $q->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $ids)))
            ->when($picked['brand'], fn ($q, $ids) => $q->whereIn('brand_id', $ids))
            ->when($picked['flag'], fn ($q, $flags) => $q->whereIn('flag', $flags));

        match ($picked['sort']) {
            'latest' => $query->latest('products.id'),
            'price_low' => $query->orderBy('price'),
            'price_high' => $query->orderByDesc('price'),
            'popular' => $query->orderByDesc('sold'),
            'name' => $query->orderBy('name'),
            default => $query->orderBy('sort')->orderBy('products.id'),
        };

        return [
            'products' => $query->paginate($picked['per_page'])->withQueryString(),
            'facets' => $facets,
            'picked' => $picked,
        ];
    }

    /** Products whose name, brand or category holds every searched word. */
    public function search(string $text): Builder
    {
        $query = Product::active();
        foreach (array_slice(preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $word) {
            $query->where(fn ($q) => $q->whereRaw("products.name like ? escape '!'", [$this->escape($word)])
                ->orWhereRaw("products.sku like ? escape '!'", [$this->escape($word)])
                ->orWhereHas('brand', fn ($q) => $q->whereRaw("brands.name like ? escape '!'", [$this->escape($word)]))
                ->orWhereHas('categories', fn ($q) => $q->whereRaw("categories.name like ? escape '!'", [$this->escape($word)])));
        }

        return $query;
    }

    private function escape(string $word): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word).'%';
    }

    private function picked(Request $request): array
    {
        $number = fn (string $key) => is_numeric($request->query($key)) ? max(0, (float) $request->query($key)) : null;
        $list = fn (string $key) => array_values(array_filter((array) $request->query($key, []), 'is_string'));
        $perPage = (int) (is_string($request->query('per_page')) ? $request->query('per_page') : 0);
        $sort = is_string($request->query('sort')) ? $request->query('sort') : '';

        return [
            'show' => in_array($request->query('show'), ['products', 'combos'], true) ? $request->query('show') : 'all',
            'min' => $number('min'),
            'max' => $number('max'),
            'category' => array_map('intval', $list('category')),
            'brand' => array_map('intval', $list('brand')),
            'flag' => $list('flag'),
            'sort' => array_key_exists($sort, self::SORTS) ? $sort : '',
            'per_page' => in_array($perPage, self::PER_PAGE, true) ? $perPage : 16,
        ];
    }
}
