@extends('layouts.shop')
@section('title', $title.' | '.setting('site_name'))
@if (isset($searched))@section('private', '1')@endif
@section('body', 'grey')
@section('content')
@php($filtered = $picked['show'] !== 'all' || $picked['category'] || $picked['brand'] || $picked['flag'] || $picked['min'] !== null || $picked['max'] !== null)
<div class="wrap crumbs-row"><h1>{{ $title }}</h1><nav class="crumbs" aria-label="{{ __('Breadcrumb') }}"><a href="{{ route('home') }}">{{ __('Home') }}</a>@if (! empty($category?->parent))<a href="{{ $category->parent->url() }}">{{ $category->parent->name }}</a>@endif<span>{{ $title }}</span></nav></div>
<form class="wrap listing" id="listing" method="get" action="{{ url()->current() }}" data-listing>
    @isset($searched)<input type="hidden" name="q" value="{{ $searched }}">@endisset
    <button type="button" class="btn line filter-open">{{ icon('filter', 16) }} {{ __('Filter') }}</button>
    <aside class="filters">
        <button type="button" class="filter-close" aria-label="{{ __('Close filters') }}">{{ icon('x', 22) }}</button>
        @if ($facets['has_combos'])
            <details open><summary>{{ __('SHOW') }}</summary>
                @foreach (['all' => __('All'), 'products' => __('Products'), 'combos' => __('Combos')] as $value => $label)<label><input type="radio" name="show" value="{{ $value }}" @checked($picked['show'] === $value)><span>{{ $label }}</span></label>@endforeach
            </details>
        @endif
        @if ($facets['max'] > 0)
            <details open><summary>{{ __('PRICE RANGE') }}</summary>
                <div class="range" data-max="{{ $facets['max'] }}">
                    <p><span>{{ __('৳') }} <i data-low>{{ number_format($picked['min'] ?? 0) }}</i></span><span>{{ __('৳') }} <i data-high>{{ number_format(min($picked['max'] ?? $facets['max'], $facets['max'])) }}</i></span></p>
                    <div><b></b><input type="range" min="0" max="{{ $facets['max'] }}" value="{{ (int) ($picked['min'] ?? 0) }}" data-name="min" @if ($picked['min']) name="min" @endif aria-label="{{ __('Lowest price') }}"><input type="range" min="0" max="{{ $facets['max'] }}" value="{{ (int) min($picked['max'] ?? $facets['max'], $facets['max']) }}" data-name="max" @if ($picked['max'] !== null) name="max" @endif aria-label="{{ __('Highest price') }}"></div>
                </div>
            </details>
        @endif
        @if ($facets['categories']->isNotEmpty())
            <details open><summary>{{ __('FILTER BY CATEGORY') }}</summary>@foreach ($facets['categories'] as $row)<label><input type="checkbox" name="category[]" value="{{ $row->id }}" @checked(in_array($row->id, $picked['category'], true))><span>{{ $row->name }}</span></label>@endforeach</details>
        @endif
        @if ($facets['brands']->isNotEmpty())
            <details open><summary>{{ __('BRANDS') }}</summary>@foreach ($facets['brands'] as $row)<label><input type="checkbox" name="brand[]" value="{{ $row->id }}" @checked(in_array($row->id, $picked['brand'], true))><span>{{ $row->name }}</span></label>@endforeach</details>
        @endif
        @if ($facets['flags']->isNotEmpty())
            <details open><summary>{{ __('PRODUCT FLAG') }}</summary>@foreach ($facets['flags'] as $flag)<label><input type="checkbox" name="flag[]" value="{{ $flag }}" @checked(in_array($flag, $picked['flag'], true))><span>{{ __($flag) }}</span></label>@endforeach</details>
        @endif
        @if ($filtered)<a class="clear" href="{{ url()->current() }}{{ isset($searched) ? '?q='.urlencode($searched) : '' }}">{{ __('Clear filters') }}</a>@endif
    </aside>
    <div class="results">
        <div class="sortbar">
            <button type="button" class="btn line filter-open in-bar only-phone">{{ icon('list', 16) }} {{ __('FILTERS') }}</button>
            <label><span class="hide-phone">{{ __('Sort By :') }}</span> <select name="sort">@foreach (App\Services\Catalog::SORTS as $value => $label)<option value="{{ $value }}" @selected($picked['sort'] === $value)>{{ __($label) }}</option>@endforeach</select></label>
            <select name="per_page" class="per" aria-label="{{ __('Products per page') }}">@foreach (App\Services\Catalog::PER_PAGE as $count)<option value="{{ $loop->first ? '' : $count }}" @selected($picked['per_page'] === $count)>{{ $loop->first ? __('Default') : $count.' '.__('items') }}</option>@endforeach</select>
        </div>
        @if ($products->isEmpty())
            <div class="nothing">{{ icon('package-open', 60) }}<p>{{ __('No products found') }}</p><small>{{ __('Try another filter or search word.') }}</small></div>
        @else
            <div class="grid four">@foreach ($products as $product)@include('partials.card')@endforeach</div>
        @endif
        {{ $products->links('partials.pager') }}
    </div>
</form>
@if (! empty($category?->description))<div class="wrap category-text">{{ $category->description }}</div>@endif
@endsection
@push('head')
<script type="application/ld+json">{!! json_encode(['@@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')], ['@type' => 'ListItem', 'position' => 2, 'name' => $title, 'item' => url()->current()]]], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush
