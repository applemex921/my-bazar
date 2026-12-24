@extends('layouts.shop')
@section('body', 'home')
@push('head')
<script type="application/ld+json">{!! App\Support\Seo::json(App\Support\Seo::website()) !!}</script>
@endpush
@section('content')
<h1 class="sr">{{ setting('seo_title', setting('site_name')) }}</h1>
<div class="wrap hero">
    @if ($sliders->isNotEmpty())
        <div class="slider" data-slider>
            @foreach ($sliders as $banner)
                <a href="{{ safe_link($banner->link) }}" @class(['on' => $loop->first])><picture>@if ($banner->phone_image)<source media="(max-width:900px)" srcset="{{ image_url($banner->phone_image) }}">@endif<img src="{{ image_url($banner->image) }}" alt="{{ $banner->title }}" width="1860" height="744" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif></picture></a>
            @endforeach
            <button class="slide-arrow prev" aria-label="{{ __('Previous') }}">{{ icon('arrow-left', 20) }}</button>
            <button class="slide-arrow next" aria-label="{{ __('Next') }}">{{ icon('arrow-right', 20) }}</button>
            <div class="slide-dots">@foreach ($sliders as $banner)<button @class(['on' => $loop->first]) aria-label="{{ __('Slide') }} {{ $loop->iteration }}"></button>@endforeach</div>
        </div>
    @endif
    @foreach ($sides->take(1) as $banner)
        <a class="side" href="{{ safe_link($banner->link) }}"><img src="{{ image_url($banner->image) }}" alt="{{ $banner->title }}" width="908" height="754"></a>
    @endforeach
</div>

@if ($categories->isNotEmpty())
<section class="wrap cats">
    <h2>{{ __('Featured Categories') }}</h2>
    <div class="carousel" data-carousel data-auto="4500">
        <button class="round prev" aria-label="{{ __('Previous') }}">{{ icon('chevron-left', 18) }}</button>
        <div class="track">@foreach ($categories as $category)<a href="{{ $category->url() }}"><img src="{{ image_url($category->image) }}" alt="" width="300" height="300" loading="lazy"><span>{{ $category->name }}</span></a>@endforeach</div>
        <button class="round next" aria-label="{{ __('Next') }}">{{ icon('chevron-right', 18) }}</button>
    </div>
</section>
@endif

@foreach ($sections as $section)
    @php($where = ($section->on_phone ? '' : ' hide-phone').($section->on_computer ? '' : ' only-phone'))
    @switch($section->type)
        @case('top_selling')
            <section class="wrap top-selling{{ $where }}">
                <h2>{{ $section->title }}</h2>
                <div class="tops">
                    @foreach ($section->rows as $product)
                        <article class="top-card">
                            @if ($product->flag)<span class="hot">{{ icon('flame', 14) }} {{ $product->flag }}</span>@endif
                            <a class="top-image" href="{{ $product->url() }}">@if ($product->savedAmount() >= 40)<span class="burst"><b>{{ number_format($product->savedAmount()) }}<small>{{ __('tk') }}</small></b>{{ __('DISCOUNT') }}</span>@endif<img src="{{ image_url($product->image) }}" alt="{{ $product->name }}" width="600" height="600" loading="lazy"></a>
                            <div>
                                <h3><a href="{{ $product->url() }}">{{ $product->name }}</a></h3>
                                @include('partials.price')
                                @if ($product->hasDiscount())<span class="save-pill">{{ __('Save') }} {{ taka($product->savedAmount()) }}</span>@endif
                                <div class="only-phone">@include('partials.buy')</div>
                                <div class="top-buttons hide-phone">
                                    @if ($product->available() > 0)
                                        <button class="btn line" data-add="{{ $product->id }}">{{ icon('shopping-cart', 17) }}{{ __('Add To Cart') }}</button>
                                        <button class="btn" data-buy="{{ $product->id }}">{{ icon('shopping-cart', 17) }}{{ __('Buy now') }}</button>
                                    @else
                                        <button class="btn line" disabled>{{ __('Out Of Stock') }}</button>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
            @break
        @case('brands')
            <section class="wrap block{{ $where }}">
                <div class="head"><h2>{{ $section->title }}</h2><a href="{{ route('brands') }}">{{ __('SEE ALL') }} {{ icon('arrow-right', 18) }}</a></div>
                <div class="carousel brands-row" data-carousel data-auto="5000" data-dots>
                    <div class="track">@foreach ($section->rows as $brand)<a href="{{ $brand->url() }}"><img src="{{ image_url($brand->logo) }}" alt="{{ $brand->name }}" height="70" loading="lazy"></a>@endforeach</div>
                </div>
            </section>
            @break
        @case('category')
            <section class="wrap block{{ $where }}">
                <div class="head"><h2>{{ $section->title }}</h2><a href="{{ $section->category->url() }}">{{ __('VIEW ALL ITEMS') }} {{ icon('arrow-right', 18) }}</a></div>
                <div class="carousel cards" data-carousel data-auto="4000" data-dots><div class="track">@foreach ($section->rows as $product)@include('partials.card')@endforeach</div></div>
            </section>
            @break
        @case('combos')
            <section class="wrap block{{ $where }}"><div class="combo-box">
                <div class="combo-head"><span>{{ icon('gift', 22) }}</span><h2>{{ $section->title }}</h2><a class="btn" href="{{ route('combos') }}">{{ __('View All Combos') }} {{ icon('arrow-right', 16) }}</a></div>
                <div class="carousel combos-row" data-carousel data-auto="4200" data-dots><div class="track">@foreach ($section->rows as $product)@include('partials.combo-card')@endforeach</div></div>
            </div></section>
            @break
        @case('banner')
            @foreach ($strips as $banner)<a class="wrap strip{{ $where }}" href="{{ safe_link($banner->link) }}"><picture>@if ($banner->phone_image)<source media="(max-width:900px)" srcset="{{ image_url($banner->phone_image) }}">@endif<img src="{{ image_url($banner->image) }}" alt="{{ $banner->title }}" width="2808" height="730" loading="lazy"></picture></a>@endforeach
            @break
        @case('just_for_you')
            <section class="wrap block{{ $where }}">
                <div class="head"><h2>{{ $section->title }}</h2><a href="{{ route('products') }}">{{ __('VIEW ALL PRODUCTS') }} {{ icon('arrow-right', 18) }}</a></div>
                <div class="grid five" id="just">@foreach ($section->rows as $product)@include('partials.card')@endforeach</div>
                <button class="load-more" data-more="{{ route('just-for-you') }}">{{ __('LOAD MORE') }}</button>
            </section>
            @break
        @case('testimonials')
            <section class="wrap block{{ $where }}">
                <h2 class="sr">{{ $section->title }}</h2>
                <div class="carousel says" data-carousel data-auto="6000" data-dots><div class="track">
                    @foreach ($section->rows as $say)
                        <figure><blockquote>{{ $say->body }}</blockquote>@include('partials.stars', ['rating' => $say->rating])<figcaption>@if ($say->avatar)<img src="{{ image_url($say->avatar) }}" alt="" width="60" height="60" loading="lazy">@else<i>{{ mb_strtoupper(mb_substr($say->name, 0, 1)) }}</i>@endif<span>{{ $say->name }}<small>{{ $say->designation }}</small></span></figcaption></figure>
                    @endforeach
                </div></div>
            </section>
            @break
    @endswitch
@endforeach
@endsection
