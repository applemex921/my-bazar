@php
    // route, its values, icon, label, badge, permission
    $menu = [
        'Overview' => [['admin.dashboard', [], 'layout-dashboard', 'Dashboard', null, null], ['admin.visitors', [], 'activity', 'Visitors', null, 'visitors'], ['admin.seo', [], 'search', 'SEO & Google', null, 'seo'], ['admin.seo.pages', [], 'tags', 'Titles & keywords', null, 'seo'], ['admin.resource.index', ['redirects'], 'corner-down-right', 'Redirects', null, 'seo']],
        'Sales' => [['admin.orders.index', [], 'shopping-bag', 'Orders', 'pending', 'orders.view'], ['admin.fraud', [], 'shield-alert', 'Fake orders', 'suspicious', 'fraud'], ['admin.resource.index', ['coupons'], 'ticket-percent', 'Coupons', null, 'coupons']],
        'Customers' => [['admin.customers', [], 'users', 'Customers', null, 'customers.view'], ['admin.tickets', [], 'message-circle', 'Messages', 'tickets', 'support'], ['admin.reviews', [], 'star', 'Reviews', 'reviews', 'reviews']],
        'Catalogue' => [['admin.products.index', [], 'package', 'Products', null, 'products.manage'], ['admin.resource.index', ['categories'], 'layout-grid', 'Categories', null, 'catalog'], ['admin.resource.index', ['brands'], 'badge-check', 'Brands', null, 'catalog']],
        'Website' => [['admin.resource.index', ['banners'], 'image', 'Banners', null, 'website'], ['admin.resource.index', ['home-sections'], 'layout-list', 'Home page', null, 'website'], ['admin.resource.index', ['menu-items'], 'menu', 'Menus', null, 'website'], ['admin.words', [], 'pencil', 'Words on the shop', null, 'website'], ['admin.settings', ['phone'], 'smartphone', 'Phone view', null, 'settings'], ['admin.resource.index', ['pages'], 'file-text', 'Pages', null, 'website'], ['admin.resource.index', ['testimonials'], 'quote', 'Customer comments', null, 'website'], ['admin.resource.index', ['posts'], 'newspaper', 'Articles', null, 'website'], ['admin.resource.index', ['faqs'], 'circle-help', 'Questions & answers', null, 'website']],
        'System' => [['admin.staff', [], 'key-round', 'Staff & permissions', null, 'staff'], ['admin.resource.index', ['bank-accounts'], 'landmark', 'Bank accounts & cards', null, 'settings'], ['admin.settings', ['gateways'], 'wallet', 'Payment gateways', null, 'settings'], ['admin.settings', ['app'], 'smartphone', 'App & web view', null, 'settings'], ['admin.settings', [], 'settings', 'Settings', null, 'settings']],
    ];
    $user = auth()->user();
    $menu = array_filter(array_map(fn ($links) => array_filter($links, fn ($link) => ! $link[5] || $user->can($link[5])), $menu));
    $isOn = function (string $route, array $params) {
        if ($route === 'admin.resource.index') return request()->route('resource') === $params[0];
        if ($route === 'admin.settings') return request()->routeIs($route) && ($params ? request()->route('tab') === $params[0] : ! in_array(request()->route('tab'), ['gateways', 'app', 'phone'], true));
        if ($route === 'admin.seo') return request()->routeIs($route);
        return request()->routeIs($route, str_replace('.index', '', $route).'.*') && ! ($route === 'admin.dashboard' && ! request()->routeIs('admin.dashboard'));
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title') | {{ setting('site_name') }} {{ strtolower($user->roleLabel()) }}</title>
<link rel="icon" href="{{ image_url(setting('favicon')) }}">
<link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body>
<aside class="side" id="side">
    <a class="side-logo" href="{{ route('admin.dashboard') }}"><img src="{{ image_url(setting('favicon')) }}" alt="" width="36" height="36"><span>{{ setting('site_name') }}<small>{{ $user->roleLabel() }} panel</small></span></a>
    <nav aria-label="Admin">@foreach ($menu as $group => $links)<p>{{ $group }}</p>@foreach ($links as [$route, $params, $image, $label, $count, $needs])<a href="{{ route($route, $params) }}" @class(['on' => $isOn($route, $params)])>{{ icon($image, 18) }}{{ $label }}@if ($count)<b data-count="{{ $count }}" @if (! $waiting[$count]) hidden @endif>{{ $waiting[$count] }}</b>@endif</a>@endforeach @endforeach</nav>
</aside>
<div class="veil" hidden></div>
<div class="page">
    <header class="head">
        <button class="burger" aria-label="Menu">{{ icon('menu', 22) }}</button>
        @can('orders.view')<form action="{{ route('admin.orders.index') }}" class="find">{{ icon('search', 17) }}<input name="q" type="search" placeholder="Find an order: number, phone or name" aria-label="Find an order" maxlength="80"></form>@endcan
        <a class="ghost" href="{{ route('home') }}" target="_blank">{{ icon('external-link', 16) }}<span>View site</span></a>
        <details class="me"><summary><i>{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</i><span>{{ $user->name }}<small>{{ $user->roleLabel() }}</small></span>{{ icon('chevron-down', 15) }}</summary><div><a href="{{ route('admin.me') }}">{{ icon('user-round', 16) }}My account</a><form method="post" action="{{ route('logout') }}">@csrf<button>{{ icon('log-out', 16) }}Log out</button></form></div></details>
    </header>
    <main>
        <div class="title"><div><h1>@yield('title')</h1>@hasSection('sub')<p>@yield('sub')</p>@endif</div><div class="title-actions">@yield('actions')</div></div>
        @if (session('ok'))<div class="note good" role="status">{{ icon('circle-check', 19) }}{{ session('ok') }}</div>@endif
        @if (session('error'))<div class="note bad" role="alert">{{ icon('triangle-alert', 19) }}{{ session('error') }}</div>@endif
        @if ($errors->any())<div class="note bad" role="alert">{{ icon('triangle-alert', 19) }}<div>@foreach ($errors->all() as $message)<div>{{ $message }}</div>@endforeach</div></div>@endif
        @yield('content')
    </main>
</div>
<div class="tip" hidden></div>
<div class="alert-new" hidden><span>{{ icon('bell', 20) }}</span><div><b>New order received</b><a href="{{ route('admin.orders.index') }}">Open orders</a></div><button aria-label="Close">{{ icon('x', 17) }}</button></div>
<script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}" data-pulse="{{ route('admin.pulse') }}" defer></script>
</body>
</html>
