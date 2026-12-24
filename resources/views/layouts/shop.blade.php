@php
    use App\Support\Seo;
    use App\Support\Storefront;
    // $seoOf is the product, category, brand, page or article this page is about.
    $seoOf ??= null;
    $pageTitle = $seoOf ? e(Seo::title($seoOf)) : (trim($__env->yieldContent('title')) ?: e(setting('seo_title', setting('site_name'))));
    $pageDescription = $seoOf ? e(Seo::description($seoOf)) : (trim($__env->yieldContent('description')) ?: e(setting('seo_description')));
    $pageImage = $seoOf && Seo::image($seoOf) ? image_url(Seo::image($seoOf)) : image_url(setting('seo_image', setting('logo')));
    $hidden = setting('seo_noindex') || $__env->hasSection('private') || $seoOf?->is_noindex;
    $pageNumber = request()->integer('page');
    $canonical = $seoOf?->canonical_url ?: url()->current().($pageNumber > 1 ? '?page='.$pageNumber : '');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{!! $pageTitle !!}</title>
<meta name="description" content="{!! $pageDescription !!}">
@if ($keywords = Seo::keywords($seoOf))<meta name="keywords" content="{{ $keywords }}">@endif
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="{{ $hidden ? 'noindex' : 'index, follow, max-image-preview:large' }}">
@unless ($__env->hasSection('private'))<link rel="canonical" href="{{ $canonical }}">@endunless
<meta property="og:type" content="@yield('og_type', 'website')">
<meta property="og:site_name" content="{{ setting('site_name') }}">
<meta property="og:title" content="{!! $pageTitle !!}">
<meta property="og:description" content="{!! $pageDescription !!}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:locale" content="en_US">
<meta property="og:image" content="{{ $pageImage }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{!! $pageTitle !!}">
<meta name="twitter:description" content="{!! $pageDescription !!}">
<meta name="twitter:image" content="{{ $pageImage }}">
@if (setting('twitter_site'))<meta name="twitter:site" content="{{ '@'.ltrim(setting('twitter_site'), '@') }}">@endif
@foreach (['google-site-verification' => 'google', 'msvalidate.01' => 'bing', 'yandex-verification' => 'yandex', 'p:domain_verify' => 'pinterest', 'facebook-domain-verification' => 'facebook'] as $metaName => $company)@if (setting("{$company}_verification"))<meta name="{{ $metaName }}" content="{{ setting("{$company}_verification") }}">
@endif @endforeach
<link rel="icon" href="{{ image_url(setting('favicon')) }}">
<link rel="preload" href="{{ asset('fonts/open-sans-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('css/shop.css') }}?v={{ filemtime(public_path('css/shop.css')) }}">
<style>:root{--main:{{ setting('color_main', '#e88327') }};--dark:{{ setting('color_dark', '#06231e') }}}</style>
<script type="application/ld+json">{!! Seo::json(Seo::shop()) !!}</script>
@stack('head')
@if (setting('ga_id'))
<script async src="https://www.googletagmanager.com/gtag/js?id={{ setting('ga_id') }}"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','{{ setting('ga_id') }}')</script>
@endif
@if (setting('gtm_id'))
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s);j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i;f.parentNode.insertBefore(j,f)})(window,document,'script','dataLayer','{{ setting('gtm_id') }}')</script>
@endif
@if (setting('pixel_id'))
<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','{{ setting('pixel_id') }}');fbq('track','PageView')</script>
@endif
{!! setting('head_code') !!}
</head>
<body class="@yield('body'){{ setting('phone_bar', '1') ? ' with-bar' : '' }}{{ in_array(setting('phone_columns'), ['1', '3'], true) ? ' phone-col-'.setting('phone_columns') : '' }}{{ setting('phone_search') ? ' phone-search' : '' }}{{ setting('phone_links') ? ' phone-links' : '' }}{{ setting('phone_cart_tab', '1') ? '' : ' no-cart-tab' }}" @if (setting('phone_bar_color') || setting('phone_bar_text')) style="--bar:{{ setting('phone_bar_color', setting('color_main', '#e88327')) }};--bar-text:{{ setting('phone_bar_text', '#ffffff') }}" @endif data-visit="" data-checkout="{{ route('checkout') }}" data-cart="{{ json_encode((object) session('cart', [])) }}">
@if (setting('gtm_id'))<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ setting('gtm_id') }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>@endif
<header class="top">
    <div class="wrap top-row">
        <button class="top-menu" data-open="side" aria-label="{{ __('Menu') }}">{{ icon('menu-side', 27) }}</button>
        <a class="logo" href="{{ route('home') }}"><img src="{{ image_url(setting('logo')) }}" alt="{{ setting('site_name') }}" height="48"></a>
        <form class="search" action="{{ route('search') }}" role="search" data-search="{{ route('suggest') }}">
            <input name="q" type="search" placeholder="{{ __('Search in...') }}" autocomplete="off" maxlength="80" aria-label="{{ __('Search products') }}" value="{{ $searched ?? '' }}">
            <button aria-label="{{ __('Search') }}">{{ icon('search', 23) }}</button>
            <div class="suggest" hidden></div>
        </form>
        <nav class="tools" aria-label="{{ __('Account and cart') }}">
            <a href="{{ route('track') }}" class="phone-extra">{{ icon('map-pinned', 25) }}<span>{{ __('Track Order') }}</span></a>
            @auth
                <a href="{{ auth()->user()->isStaff() ? route('admin.dashboard') : route('account') }}" class="phone-extra">{{ icon('user-round', 25) }}<span>{{ __('My Account') }}</span></a>
            @else
                <a href="{{ route('login') }}" class="phone-extra">{{ icon('user-round', 25) }}<span>{{ __('Sign In') }}</span></a>
            @endauth
            <a href="{{ route('account.wishlist') }}" class="hide-phone">{{ icon('heart', 25) }}<span>{{ __('Wishlist') }}</span></a>
            <button data-open="cart" class="tool-cart">{{ icon('shopping-cart', 25) }}<b class="badge" data-cart-count>{{ count(session('cart', [])) }}</b><span>{{ __('Cart') }}</span></button>
            <button data-open="menu" class="hide-phone">{{ icon('menu', 25, 'more-icon') }}<span>{{ __('More') }}</span></button>
        </nav>
    </div>
</header>
<nav @class(['bar', 'hide-phone' => ! setting('phone_categories')]) aria-label="{{ __('Categories') }}">
    <ul class="wrap">
        @foreach (Storefront::menu('main') as $item)
            @php($children = $item->category?->children ?? collect())
            <li @class(['has-sub' => $children->isNotEmpty()])>
                <a href="{{ $item->href() }}" @class(['on' => url()->current() === $item->href()])>{{ $item->label }}@if ($children->isNotEmpty()){{ icon('chevron-down', 15) }}@endif</a>
                @if ($children->isNotEmpty())
                    <ul class="sub">@foreach ($children as $child)<li><a href="{{ $child->url() }}">{{ $child->name }}</a></li>@endforeach</ul>
                @endif
            </li>
        @endforeach
    </ul>
</nav>

<main>@yield('content')</main>

<footer class="foot">
    <div class="wrap foot-grid">
        <div class="foot-about">
            <a href="{{ route('home') }}"><img src="{{ image_url(setting('logo')) }}" alt="{{ setting('site_name') }}" height="48" loading="lazy"></a>
            <p>{{ setting('about') }}</p>
            <ul class="foot-contact">
                @if (setting('address'))<li>{{ icon('map-pin', 17) }}{{ setting('address') }}</li>@endif
                @if (setting('phone'))<li>{{ icon('phone', 17) }}<a href="tel:{{ preg_replace('/[^+\d]/', '', setting('phone')) }}">{{ setting('phone') }}</a></li>@endif
                @if (setting('email'))<li>{{ icon('mail', 17) }}<a href="mailto:{{ setting('email') }}">{{ setting('email') }}</a></li>@endif
            </ul>
            <div class="social">
                @foreach (['facebook', 'twitter', 'instagram'] as $social)
                    @if (setting($social))<a href="{{ safe_link(setting($social)) }}" aria-label="{{ __(ucfirst($social)) }}">{{ icon($social, 19) }}</a>@endif
                @endforeach
            </div>
            @php($apk = setting('app_button') ? setting('app_apk_url') : null)
            @if (setting('play_store') || setting('app_store') || $apk)
                <h4>{{ __('Download App on Mobile :') }}</h4>
                <div class="apps">
                    @if (setting('play_store'))<a class="app dark" href="{{ safe_link(setting('play_store')) }}">{{ icon('play', 24) }}<span><small>{{ __('GET IT ON') }}</small>{{ __('Google Play') }}</span></a>@endif
                    @if ($apk)<a class="app dark" href="{{ safe_link($apk) }}">{{ icon('smartphone', 24) }}<span><small>{{ __('DOWNLOAD') }}</small>{{ __('Android APK') }}</span></a>@endif
                    @if (setting('app_store'))<a class="app" href="{{ safe_link(setting('app_store')) }}">{{ icon('apple', 24) }}<span><small>{{ __('Download on the') }}</small>{{ __('App Store') }}</span></a>@endif
                </div>
            @endif
        </div>
        @foreach (['information' => __('Information'), 'shop_by' => __('Shop By'), 'support' => __('Support'), 'policy' => __('Consumer Policy')] as $location => $heading)
            <div class="foot-links">
                <h3>{{ $heading }}</h3>
                <ul>@foreach (Storefront::menu($location) as $item)<li><a href="{{ $item->href() }}">{{ $item->label }}</a></li>@endforeach</ul>
            </div>
        @endforeach
    </div>
    <div class="wrap foot-end">
        <p>{{ setting('copyright') }}</p>
        <div class="paywith"><strong>{{ __('Pay With') }}</strong>
            <ul>@foreach ([['VISA', '#1a1f71'], [__('Mastercard'), '#c8102e'], ['AMEX', '#1f72cd'], ['bKash', '#d12053'], [__('Nagad'), '#e2231a'], [__('Rocket'), '#8a288f'], [__('Upay'), '#0a5cab'], [__('Nexus'), '#00703c'], [__('CityTouch'), '#d71920'], [__('Bank Asia'), '#0054a6'], ['COD', '#3f4a45']] as [$name, $color])<li style="color:{{ $color }}">{{ __($name) }}</li>@endforeach</ul>
        </div>
    </div>
</footer>

<button class="cart-tab" data-open="cart" aria-label="{{ __('Open cart') }}">
    <span>{{ icon('shopping-bag', 24) }}<b><i data-cart-lines>{{ count(session('cart', [])) }}</i> {{ __('Items') }}</b></span>
    <em data-cart-total>{{ taka(app(App\Services\Cart::class)->subtotal(), 2) }}</em>
</button>
<button class="to-top" aria-label="{{ __('Back to top') }}" hidden><svg width="44" height="44" viewBox="0 0 44 44" aria-hidden="true"><circle cx="22" cy="22" r="20.5" fill="none" stroke="currentColor" stroke-width="2" pathLength="100" stroke-dasharray="0 100"/></svg><span>{{ icon('chevron-up', 18) }}</span></button>

<div class="chat">
    <div class="chat-box" hidden role="dialog" aria-label="{{ __('Message us') }}">
        <div class="chat-hello">
            <img src="{{ image_url(setting('favicon')) }}" alt="" width="40" height="40">
            <p class="chat-title">{{ setting('chat_title') }}</p>
            <p>{{ setting('chat_text') }}</p>
        </div>
        <button class="chat-start">{{ icon('message-circle-more', 26) }}<span><b>{{ __('মেসেজ করুন।') }}</b><small>{{ __('আমরা আপনাকে কল বা মেসেজ দেব') }}</small></span></button>
        <form class="chat-form" action="{{ route('message') }}" method="post" hidden>
            @csrf
            <input name="name" placeholder="{{ __('আপনার নাম') }}" maxlength="100" value="{{ auth()->user()?->name }}" aria-label="{{ __('আপনার নাম') }}">
            <input name="phone" placeholder="{{ __('মোবাইল নম্বর') }}" maxlength="60" value="{{ auth()->user()?->phone }}" aria-label="{{ __('মোবাইল নম্বর') }}">
            <textarea name="body" rows="3" placeholder="{{ __('আপনার মেসেজ') }}" maxlength="2000" aria-label="{{ __('আপনার মেসেজ') }}"></textarea>
            <button>{{ __('পাঠান') }} {{ icon('send', 16) }}</button>
        </form>
    </div>
    <button class="chat-button" aria-label="{{ __('Message us') }}">{{ icon('message-circle-more', 27, 'when-closed') }}{{ icon('chevron-down', 27, 'when-open') }}</button>
</div>

<div class="shade" hidden></div>
<aside class="drawer" id="drawer-cart" aria-label="{{ __('Shopping cart') }}" inert data-url="{{ route('cart') }}"><div class="drawer-body"><p class="loading">{{ __('Loading...') }}</p></div></aside>
<aside class="drawer" id="drawer-menu" aria-label="{{ __('Menu') }}" inert>
    <div class="drawer-head"><b>{{ __('MENU') }}</b><button data-close>{{ __('Close') }} {{ icon('arrow-right', 18) }}</button></div>
    <div class="menu-body">
        <div class="menu-quick">
            <a href="{{ route('track') }}">{{ icon('map-pinned', 20) }}{{ __('Track Order') }}</a>
            <a href="{{ route('account.wishlist') }}">{{ icon('heart', 20) }}{{ __('Wishlist') }}</a>
            <a href="{{ auth()->check() ? route('account') : route('login') }}">{{ icon('user-round', 20) }}{{ auth()->check() ? __('My Account') : __('Sign In') }}</a>
            <a href="{{ route('brands') }}">{{ icon('badge-check', 20) }}{{ __('Brands') }}</a>
        </div>
        <h4>{{ __('Categories') }}</h4>
        @foreach (Storefront::menu('main') as $item)
            @php($children = $item->category?->children ?? collect())
            @if ($children->isNotEmpty())
                <details><summary>{{ $item->label }}{{ icon('chevron-down', 16) }}</summary><a href="{{ $item->href() }}">{{ __('All') }} {{ $item->label }}</a>@foreach ($children as $child)<a href="{{ $child->url() }}">{{ $child->name }}</a>@endforeach</details>
            @else
                <a href="{{ $item->href() }}">{{ $item->label }}</a>
            @endif
        @endforeach
        <h4>{{ __('Help') }}</h4>
        @foreach (Storefront::menu('support')->concat(Storefront::menu('policy')) as $item)<a href="{{ $item->href() }}">{{ $item->label }}</a>@endforeach
    </div>
</aside>
<aside class="drawer drawer-side only-phone" id="drawer-side" aria-label="{{ __('Menu') }}" inert>
    <div class="side-body">
        @if (setting('phone_menu_account', '1'))
        <a class="side-hello" href="{{ auth()->check() ? (auth()->user()->isStaff() ? route('admin.dashboard') : route('account')) : route('login') }}"><i>{{ icon('user-face', 38) }}</i><span><b>{{ __('Hello there!') }}</b>{{ auth()->user()?->name ?? __('Signin') }}</span></a>
        @endif
        <nav class="side-list" aria-label="{{ __('Categories') }}">
            @foreach (Storefront::menu('main') as $item)
                @php($children = $item->category?->children ?? collect())
                @if ($children->isNotEmpty())
                    <details><summary>{{ $item->label }}{{ icon('chevron-right', 17) }}</summary><a href="{{ $item->href() }}">{{ __('All') }} {{ $item->label }}</a>@foreach ($children as $child)<a href="{{ $child->url() }}">{{ $child->name }}</a>@endforeach</details>
                @else
                    <a href="{{ $item->href() }}">{{ $item->label }}</a>
                @endif
            @endforeach
        </nav>
        @if (Storefront::menu('phone')->isNotEmpty())
        <h4>{{ __('Quick Links') }}</h4>
        <nav class="side-list side-links" aria-label="{{ __('Quick Links') }}">
            @foreach (Storefront::menu('phone') as $item)<a href="{{ $item->href() }}">{{ icon(match (true) { str_contains((string) $item->url, 'wishlist') => 'heart', str_contains((string) $item->url, 'faq') => 'circle-help', str_contains((string) $item->url, 'about') => 'user', str_contains((string) $item->url, 'track') => 'map-pinned', default => 'link' }, 20) }}{{ $item->label }}</a>@endforeach
        </nav>
        @endif
        @if (setting('phone_contacts'))
        <div class="menu-contact">
            @if (setting('phone'))<a href="tel:{{ preg_replace('/[^+\d]/', '', setting('phone')) }}">{{ icon('phone', 20) }}<span>{{ __('Call Us') }}</span></a>@endif
            @if (setting('whatsapp'))<a href="https://wa.me/{{ preg_replace('/\D/', '', setting('whatsapp')) }}" target="_blank" rel="noopener">{{ icon('whatsapp', 20) }}<span>{{ __('WhatsApp') }}</span></a>@endif
            @if (setting('messenger'))<a href="{{ setting('messenger') }}" target="_blank" rel="noopener">{{ icon('send', 20) }}<span>{{ __('Messenger') }}</span></a>@endif
        </div>
        @endif
    </div>
</aside>
<button class="side-close only-phone" data-close aria-label="{{ __('Close') }}">{{ icon('x', 32) }}</button>
@if (setting('phone_added_pop', '1'))<div class="cart-pop only-phone" hidden aria-hidden="true">{{ icon('shopping-cart', 66) }}</div>@endif
<div class="toasts" role="status" aria-live="polite">
    @foreach (['ok' => 'good', 'error' => 'bad'] as $key => $kind)
        @if (session($key))<div class="toast {{ $kind }}">{{ icon($kind === 'good' ? 'check' : 'shield-alert', 21) }}<span>{{ session($key) }}</span></div>@endif
    @endforeach
    @if ($errors->any())<div class="toast bad">{{ icon('shield-alert', 21) }}<span>{{ $errors->first() }}</span></div>@endif
</div>
<template id="icons"><i data-name="good">{{ icon('check', 21) }}</i><i data-name="bad">{{ icon('shield-alert', 21) }}</i></template>
@if (setting('phone_bar', '1'))
<nav class="phone-bar" aria-label="{{ __('Quick menu') }}">
    @if (setting('phone_bar_home', '1'))<a href="{{ route('home') }}" @class(['on' => request()->routeIs('home')])>{{ icon('house', 21) }}<span>{{ __('Home') }}</span></a>@endif
    @if (setting('phone_bar_menu', '1'))<button data-open="side">{{ icon('grid-round', 20) }}<span>{{ __('Menu') }}</span></button>@endif
    @if (setting('phone_bar_cart', '1'))<button data-open="cart">{{ icon('shopping-bag', 21) }}<b data-cart-count>{{ count(session('cart', [])) }}</b><span>{{ __('Cart') }}</span></button>@endif
    @if (setting('phone_bar_search', '1'))<button data-find>{{ icon('search', 21) }}<span>{{ __('Search') }}</span></button>@endif
    @if (setting('phone_bar_account', '1'))<a href="{{ auth()->check() ? (auth()->user()->isStaff() ? route('admin.dashboard') : route('account')) : route('login') }}" @class(['on' => request()->routeIs('account*', 'login', 'register')])>{{ icon('user-round', 21) }}<span>{{ __('Account') }}</span></a>@endif
</nav>
@endif
<script type="application/json" id="words">{!! json_encode((object) App\Support\Words::forScript(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
<script src="{{ asset('js/shop.js') }}?v={{ filemtime(public_path('js/shop.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
