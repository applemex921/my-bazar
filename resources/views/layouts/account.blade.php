@extends('layouts.shop')
@section('title', $heading.' | '.setting('site_name'))
@section('private', '1')
@section('body', 'grey')
@section('content')
@php
    $me = auth()->user();
    $links = [['account', 'layout-dashboard', 'Dashboard'], ['account.orders', 'shopping-bag', 'My orders'], ['account.referral', 'share-2', 'Referral'], ['account.wishlist', 'heart', "Wishlist's"], ['account.coupons', 'ticket-percent', 'Promo/ Coupon'], ['account.addresses', 'map-pin', 'Address'], ['account.payments', 'wallet', 'Payments'], ['account.reviews', 'star', 'Product reviews'], ['account.tickets', 'headset', 'Support tickets'], ['account.profile', 'user-round', 'Manage profile'], ['account.special', 'calendar-heart', 'Manage Special Day'], ['account.password', 'lock', 'Change Password'], ['account.agent', 'handshake', 'Become an Agent']];
@endphp
<div class="wrap account"><div class="acc-cover"></div><div class="acc-grid">
    <aside class="acc-side"><div class="acc-name">@if ($me->avatar)<img src="{{ image_url($me->avatar) }}" alt="">@endif<div><b>{{ $me->name }}</b><small>{{ $me->email ?? $me->phone }}</small></div></div>
        <nav aria-label="{{ __('Account') }}">@foreach ($links as [$route, $image, $label])<a href="{{ route($route) }}" @class(['on' => request()->routeIs($route)]) @if (request()->routeIs($route)) aria-current="page" @endif>{{ icon($image, 18) }}{{ __($label) }}@if ($route === 'account.tickets' && $unread)<b class="unread">{{ $unread }}</b>@endif{{ icon('arrow-right', 18, 'go') }}</a>@endforeach
            @unless ($me->isStaff())<a class="red" href="{{ route('account.profile') }}#delete">{{ icon('trash-2', 18) }}{{ __('Delete My Account') }}</a>@endunless
            <form method="post" action="{{ route('logout') }}">@csrf<button>{{ icon('log-out', 18) }}{{ __('Logout') }}</button></form></nav></aside>
    <div class="acc-main">@yield('main')</div>
</div></div>
@endsection
