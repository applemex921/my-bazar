@extends('layouts.shop')
@section('title', __('Order').' '.$order->number.' | '.setting('site_name'))
@section('private', '1')
@section('body', 'grey')
@section('content')
@php($link = App\Http\Controllers\CheckoutController::link('order.invoice', $order))
<div class="wrap done">
    <section class="box" style="padding:0;overflow:hidden">
        <div class="done-top">
            @if ($order->isClosed())
                <h1>{{ __('This order is') }} {{ strtolower($order->statusLabel()) }}</h1>
            @else
                <div class="done-mark">{{ icon('check', 46) }}</div><h1>{{ __('Thank you,') }} {{ $order->name }}!</h1>
                <p>{{ $order->payment_status === 'review' ? __('We received your order and are checking your payment.') : __('Your order has been placed. We will call you soon to confirm it.') }}</p>
            @endif
            <div><div class="done-number">{{ __('Order number') }} <b>{{ $order->number }}</b><button data-copy="{{ $order->number }}" aria-label="{{ __('Copy order number') }}">{{ icon('copy', 18) }}</button></div></div>
            <div class="done-actions"><a class="btn big" href="{{ $link }}">{{ icon('download', 19) }}{{ __('Download PDF') }}</a><a class="btn dark big" href="{{ route('track', ['number' => $order->number]) }}">{{ icon('map-pinned', 19) }}{{ __('Track Order') }}</a><a class="btn line big" href="{{ route('home') }}">{{ __('Continue shopping') }}</a></div>
            @if ($order->payment_method !== 'cod' && ! $order->isClosed() && $order->payment_status !== 'review' && $order->paid_amount < $order->advanceDue())<p style="margin-top:20px"><a class="link" href="{{ App\Http\Controllers\CheckoutController::link('order.pay', $order) }}">{{ __('Payment is not done yet. Pay') }} {{ taka($order->advanceDue() - $order->paid_amount, 2) }} {{ __('now') }}</a></p>@endif
        </div>
        <div class="facts"><div><small>{{ __('Date') }}</small><b>{{ $order->created_at->format('d M Y, h:i A') }}</b></div><div><small>{{ __('Payment') }}</small><b>{{ $order->paymentLabel() }}</b></div><div><small>{{ __('Delivery by') }}</small><b>{{ $order->estimated_delivery?->format('d M Y') ?? __('We will tell you') }}</b></div><div><small>{{ __('Total') }}</small><b>{{ taka($order->total, 2) }}</b></div></div>
        <div style="padding:20px 26px 26px">
            @include('partials.order-items')
            <div class="sums" style="max-width:340px;margin-left:auto;padding-top:12px"><p>{{ __('Sub total') }}<b>{{ taka($order->subtotal, 2) }}</b></p><p>{{ __('Delivery cost') }}<b>{{ taka($order->shipping, 2) }}</b></p>@if ($order->discount > 0)<p class="less">{{ __('Discount') }}<b>-{{ taka($order->discount, 2) }}</b></p>@endif<p class="sum-total">{{ __('Total') }}<b>{{ taka($order->total, 2) }}</b></p>@if ($order->paid_amount > 0)<p>{{ __('Paid') }}<b>{{ taka($order->paid_amount, 2) }}</b></p><p>{{ __('Pay on delivery') }}<b>{{ taka($order->due(), 2) }}</b></p>@endif</div>
            <p class="address-now" style="margin:18px 0 0"><b>{{ __('DELIVERY ADDRESS') }}</b>{{ $order->name }}, {{ $order->phone }}<br>{{ $order->fullAddress() }}</p>
        </div>
    </section>
</div>
@endsection
