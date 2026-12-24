@extends('layouts.shop')
@section('title', __('Checkout').' | '.setting('site_name'))
@section('private', '1')
@section('body', $cart->count() ? 'grey paying' : 'grey')
@section('content')
@php
    $user = auth()->user();
    $first = collect($methods)->firstWhere('on', true)['key'] ?? null;
@endphp
<div class="page-head"><h1>{{ __('Checkout') }}</h1><nav class="crumbs" aria-label="{{ __('Breadcrumb') }}"><a href="{{ route('home') }}">{{ __('Home') }}</a><span>{{ __('Checkout') }}</span></nav></div>
@if ($cart->count() === 0)
    <div class="wrap"><div class="nothing">{{ icon('shopping-cart', 60) }}<p>{{ __('Your cart is empty') }}</p><small>{{ __('Add a product first, then come back here.') }}</small><br><br><a class="btn" href="{{ route('products') }}">{{ __('Continue shopping') }}</a></div></div>
@else
<div class="wrap">
    @guest<div class="member"><p>{{ __('Have any account? please login or register') }}</p><div><a class="btn line" href="{{ route('login') }}">{{ __('Login') }}</a><a class="btn" href="{{ route('register') }}">{{ __('Register') }}</a></div></div>@endguest
    <form id="checkout" class="checkout bare" method="post" action="{{ route('checkout.store') }}" novalidate data-coupon="{{ route('coupon.apply') }}" data-summary="{{ json_encode($summary) }}">
        @csrf
        <div>
            <section class="box"><h2>{{ __('Order review') }}</h2><div class="order-lines">@include('partials.order-review')</div></section>
            <section class="box"><h2>{{ __('Shipping Address') }}</h2>
                <div class="two">
                    <label class="field"><span>{{ __('Your Full Name') }} <em>*</em></span><input name="name" maxlength="100" autocomplete="name" value="{{ $saved->name ?? $user?->name }}" placeholder="{{ __('Your Full Name *') }}"></label>
                    <label class="field"><span>{{ __('Mobile Number') }} <em>*</em></span><div class="prefix"><b>88</b><input name="phone" inputmode="tel" autocomplete="tel-national" maxlength="17" value="{{ $saved->phone ?? $user?->phone }}" placeholder="017********"></div></label>
                </div>
                <label class="field"><span>{{ __('Email (Optional)') }}</span><input name="email" type="email" maxlength="150" autocomplete="email" value="{{ $user?->email }}" placeholder="example@gmail.com (Optional)"></label>
                <div class="address-now hide-phone"><b>{{ __('YOUR ADDRESS') }}</b><span></span></div>
                <label class="field"><span>{{ __('Address') }} <em>*</em></span><input name="address" maxlength="250" autocomplete="street-address" value="{{ $saved->address ?? $user?->address }}" placeholder="{{ __('ex: House no. / building / street / area') }}"></label>
                @include('partials.place-fields', ['values' => ['district' => $saved?->district, 'thana' => $saved?->thana]])
            </section>
            @if (setting('map_enabled', '1'))<section @class(['box', 'hide-phone' => ! setting('phone_map')])><h2>{{ __('Your location on the map') }} <small>{{ __('(Optional)') }}</small></h2><p class="locate-lead">{{ __('Helps the delivery person find you. The shop sees it only on this order.') }}</p>@include('partials.locate', ['place' => $user?->lat !== null ? $user : null])</section>@endif
            <section class="box bill"><h2 class="hide-phone">{{ __('Billing Address') }}</h2>
                <label class="bill-phone only-phone"><h2>{{ __('Billing Address') }}</h2><input type="checkbox" class="round-check" aria-label="{{ __('Use another billing address') }}"></label>
                <label class="same hide-phone"><input type="checkbox" name="bill_other" value="0" checked>{{ __('Same as shipping address') }}</label>
                <div class="billing" hidden><br>
                    <div class="two"><label class="field"><span>{{ __('Name') }} <em>*</em></span><input name="billing[name]" maxlength="100" placeholder="{{ __('Name *') }}"></label><label class="field"><span>{{ __('Mobile Number') }} <em>*</em></span><input name="billing[phone]" inputmode="tel" maxlength="17" placeholder="017********"></label></div>
                    <label class="field"><span>{{ __('Address') }} <em>*</em></span><input name="billing[address]" maxlength="250" placeholder="{{ __('ex: House no. / building / street / area') }}"></label>
                    @include('partials.place-fields', ['prefix' => 'billing', 'values' => [], 'districtOnly' => true])
                </div>
            </section>
        </div>
        <div>
            <section class="box"><h2>{{ __('Payment method') }}</h2>
                <div class="field"><div class="pays">
                    @foreach ($methods as $method)<label @class(['pay', 'no' => ! $method['on']])><input type="radio" name="payment_method" value="{{ $method['key'] }}" @checked($first === $method['key']) @disabled(! $method['on'])>@if ($method['logo'])<img src="{{ image_url($method['logo']) }}" alt="" height="26">@else{{ icon($method['icon'], 26) }}@endif<span>{{ $method['label'] }}@unless ($method['on'])<small>{{ __('Not available now') }}</small>@endunless</span></label>@endforeach
                </div></div>
                <div class="plan-box" hidden><p class="label">{{ __('Choose Payment Plan') }}</p>
                    <div class="plans">@foreach ([50 => __('50% Advance'), 75 => __('75% Advance'), 100 => __('Full payment')] as $percent => $label)<label><input type="radio" name="advance_percent" value="{{ $percent }}" @checked($percent === 100)><b>{{ $label }}</b><small></small></label>@endforeach</div>
                </div>
            </section>
            <section class="box">
                <details class="coupon" @if ($summary['coupon']) open @endif><summary>{{ __('Have any coupon or gift voucher?') }}{{ icon('chevron-down', 18) }}</summary>
                    <div data-coupon-off><input id="coupon-code" placeholder="{{ __('Enter Coupon') }}" maxlength="40" aria-label="{{ __('Coupon code') }}"><button type="button" class="btn" id="coupon-apply">{{ __('Apply coupon') }}</button></div>
                    <div data-coupon-on hidden><span class="pill added">{{ icon('ticket-percent', 14) }} <b></b> {{ __('applied') }}</span><button type="button" class="link red" id="coupon-remove">{{ __('Remove') }}</button></div>
                </details>
            </section>
            <section class="box">
                <div class="sums"><p>{{ __('Sub total') }}<b data-sum="subtotal"></b></p><p>{{ __('Delivery cost') }}<b data-sum="shipping"></b></p><p class="less" hidden><span>{{ __('Discount') }}</span><b data-sum="discount"></b></p><p class="sum-total">{{ __('Total') }}<b data-sum="total"></b></p></div>
            </section>
            <section class="box"><h2>{{ __('Special notes') }} <small>{{ __('(Optional)') }}</small></h2>
                <label class="field"><span>{{ __('Special notes (Optional)') }}</span><textarea name="notes" rows="2" maxlength="90"></textarea><small class="count"></small></label>
            </section>
                <div class="field"><label class="tick agree"><input type="checkbox" name="agree" value="1" checked><span>{{ __('I have read and agree to the') }} <a href="{{ route('page', 'terms-conditions') }}" target="_blank">{{ __('Terms and Conditions') }}</a>, <a href="{{ route('page', 'privacy-policy') }}" target="_blank">{{ __('Privacy Policy') }}</a> {{ __('and') }} <a href="{{ route('page', 'refund-policy') }}" target="_blank">{{ __('Refund Policy') }}</a></span></label></div>
                <button class="btn place" @disabled(! $first)>{{ __('PLACE ORDER') }}</button>
        </div>
    </form>
</div>
<script type="application/json" id="places">@json(config('locations'))</script>
@endif
@endsection
