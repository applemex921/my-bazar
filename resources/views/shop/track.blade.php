@extends('layouts.shop')
@section('title', __('Track Your Order').' | '.setting('site_name'))
@section('description', __('Write your order number to see where your parcel is now, what has been done so far and when it should reach you.'))
@section('canonical', route('track'))
@php
    $icons = ['pending' => 'clipboard-list', 'confirmed' => 'clipboard-check', 'processing' => 'settings', 'packed' => 'package', 'shipped' => 'truck', 'out_for_delivery' => 'bike', 'delivered' => 'package-check'];
    $hide = fn (string $text) => mb_substr($text, 0, 2).str_repeat('*', max(3, mb_strlen($text) - 2));
    $call = preg_replace('/[^+\d]/', '', (string) setting('phone'));
    $chat = preg_replace('/\D/', '', (string) setting('whatsapp'));
    if ($order) {
        $steps = App\Models\Order::STEPS;
        $at = $order->stepIndex();
        $done = $order->status === 'delivered';
        $percent = max(0, (int) round($at / (count($steps) - 1) * 100));
        // When each step happened, as far as it was written down.
        $times = $order->events->whereNotNull('status')->groupBy('status')->map(fn ($events) => $events->min('created_at'));
        $times['pending'] ??= $order->created_at;
        [$head, $line] = [
            'pending' => [__('We have your order'), __('We will call you soon to confirm it.')],
            'confirmed' => [__('Your order is confirmed'), __('We are getting your products ready.')],
            'processing' => [__('We are preparing your order'), __('Your products are being picked and checked.')],
            'packed' => [__('Packed and ready to go'), __('Your parcel waits for the courier.')],
            'shipped' => [__('Your parcel is on the way'), __('It has left us and is moving to your area.')],
            'out_for_delivery' => [__('Arriving soon'), __('The delivery person has your parcel. Please keep your phone near you.')],
            'delivered' => [__('Delivered'), __('Thank you for shopping with us.')],
            'cancelled' => [__('This order was cancelled'), __('Nothing will be sent. If this is a mistake, please contact us.')],
            'returned' => [__('This order came back to us'), __('Please contact us if you have a question about it.')],
        ][$order->status];
        $days = $order->estimated_delivery ? (int) today()->diffInDays($order->estimated_delivery, false) : null;
        $when = match (true) { $days === null => null, $days < 0 => __('It is a little late. We are sorry.'), $days === 0 => __('Today'), $days === 1 => __('Tomorrow'), default => __('In :n days', ['n' => $days]) };
    }
@endphp
@section('content')
<div class="tracking">
    <section class="track-hero">
        <span class="live">{{ __('LIVE ORDER TRACKING') }}</span><h1>{{ __('Track Your Order') }}</h1><p>{{ __('Real-time updates on your shipment progress') }}</p>
        <form class="track-form"><input name="number" value="{{ $number }}" placeholder="{{ __('Enter order number...') }}" aria-label="{{ __('Order number') }}" maxlength="30" required @if ($number === '') autofocus @endif><button class="btn">{{ icon('search', 18) }}{{ __('Search') }}</button></form>
        <svg class="wave" viewBox="0 0 1440 60" preserveAspectRatio="none" aria-hidden="true"><path fill="currentColor" d="M0 34c240 34 480 34 720 8s480-34 720 0v18H0z"/></svg>
    </section>
    <div class="track-body">
        @if ($order)
            <section @class(['trip', 'closed' => $order->isClosed(), 'done' => $done])>
                <div class="trip-top">
                    <div class="trip-now"><span class="trip-badge">{{ icon($order->isClosed() ? 'circle-x' : $icons[$order->status], 30) }}</span><div><small>{{ $order->statusLabel() }}</small><h2>{{ $head }}</h2><p>{{ $line }}</p></div></div>
                    @if (! $order->isClosed())<div class="trip-date">@if ($done)<small>{{ __('Delivered on') }}</small><b>{{ ($times['delivered'] ?? $order->updated_at)->format('d M') }}</b><span>{{ ($times['delivered'] ?? $order->updated_at)->format('l, h:i A') }}</span>@elseif ($order->estimated_delivery)<small>{{ __('Expected delivery') }}</small><b>{{ $order->estimated_delivery->format('d M') }}</b><span>{{ $when }}</span>@else<small>{{ __('Expected delivery') }}</small><b>{{ __('Soon') }}</b><span>{{ __('We will tell you the date') }}</span>@endif</div>@endif
                </div>
                @if (! $order->isClosed())
                <div class="road" style="--go:{{ $percent }}%"><div class="road-line"><i></i></div><span class="road-truck">{{ icon($done ? 'house' : ($order->status === 'out_for_delivery' ? 'bike' : 'truck'), 20) }}</span><p><span>{{ icon('store', 16) }}{{ setting('site_name') }}</span><b>{{ $percent }}{{ __('% done') }}</b><span>{{ $order->thana ? $order->thana.', ' : '' }}{{ $order->district }}{{ icon('map-pin', 16) }}</span></p></div>
                <ol class="stops">@foreach ($steps as $key => $label)<li @class(['past' => $loop->index <= $at, 'now' => $loop->index === $at && ! $done]) @if ($loop->index === $at) aria-current="step" @endif><i>{{ icon($loop->index < $at || $done ? 'check' : $icons[$key], 19) }}</i><div><b>{{ __($label) }}</b><small>{{ $loop->index <= $at && isset($times[$key]) ? $times[$key]->format('d M, h:i A') : '' }}</small></div></li>@endforeach</ol>
                @endif
                <div class="trip-foot"><p>{{ __('Order') }} <b>{{ $order->number }}</b><button type="button" class="link" data-copy="{{ $order->number }}">{{ icon('copy', 15) }}{{ __('Copy') }}</button></p><p>{{ __('Placed') }} {{ $order->created_at->format('d M Y, h:i A') }}</p>@if ($order->courier)<p>{{ icon('truck', 16) }}{{ $order->courier }}@if ($order->courier_tracking) <b>{{ $order->courier_tracking }}</b><button type="button" class="link" data-copy="{{ $order->courier_tracking }}">{{ icon('copy', 15) }}{{ __('Copy') }}</button>@endif</p>@endif<button type="button" class="link share" data-copy="{{ route('track', ['number' => $order->number]) }}">{{ icon('share-2', 15) }}{{ __('Copy tracking link') }}</button></div>
            </section>
            <div class="track-two">
                <div><section class="track-card"><h3>{{ __('Tracking history') }}</h3>
                    @foreach ($order->events->groupBy(fn ($event) => $event->created_at->toDateString()) as $day => $events)
                    <p class="day">{{ $events[0]->created_at->isToday() ? __('Today') : ($events[0]->created_at->isYesterday() ? __('Yesterday') : $events[0]->created_at->format('l, d F Y')) }}</p>
                    <ol @class(['log', 'newest' => $loop->first])>@foreach ($events as $event)<li><b>{{ in_array($event->message, $steps, true) ? __($event->message) : $event->message }}</b><small><span>{{ icon('clock', 13) }} {{ $event->created_at->format('h:i A') }}</span>@if ($event->location)<span>{{ icon('map-pin', 13) }} {{ $event->location }}</span>@endif</small></li>@endforeach</ol>
                    @endforeach
                </section>
                    <section class="track-card"><h3>{{ __('In this parcel') }} <span>{{ $order->items->sum('quantity') }} {{ (int) $order->items->sum('quantity') === 1 ? __('item') : __('items') }}</span></h3>@include('partials.order-items')</section>
                </div>
                <div>
                    <section class="track-card rows"><h3>{{ __('Delivery details') }}</h3>
                        <p><span>{{ icon('user-round', 16) }}{{ __('Customer') }}</span><b>{{ $hide($order->name) }}</b></p><p><span>{{ icon('phone', 16) }}{{ __('Mobile') }}</span><b>{{ substr($order->phone, 0, 3) }}*****{{ substr($order->phone, -3) }}</b></p><p><span>{{ icon('map-pin', 16) }}{{ __('Going to') }}</span><b>{{ $order->thana ? $order->thana.', ' : '' }}{{ $order->district }}</b></p><p><span>{{ icon('wallet', 16) }}{{ __('Payment') }}</span><b>{{ $order->paymentLabel() }}</b></p>
                        @if (! $order->isClosed())<div class="to-pay"><span>{{ $order->due() > 0 ? __('To pay on delivery') : __('Payment') }}</span><b>{{ $order->due() > 0 ? taka($order->due(), 2) : __('Fully paid') }}</b></div>@endif
                    </section>
                    <section class="help-card"><b>{{ __('Questions about this parcel?') }}</b><p>{{ __('Tell us your order number and we will look at once.') }}</p><div>@if ($call)<a class="btn" href="tel:{{ $call }}">{{ icon('phone', 17) }}{{ __('Call us') }}</a>@endif @if ($chat)<a class="btn line" href="https://wa.me/{{ $chat }}?text={{ rawurlencode(__('Order').' '.$order->number) }}" target="_blank" rel="noopener">{{ icon('message-circle', 17) }}{{ __('WhatsApp') }}</a>@endif</div></section>
                </div>
            </div>
        @elseif ($number !== '')
            <section class="track-card track-missing"><span>{{ icon('package', 44) }}</span><h2>{{ __('Order Not Found') }}</h2><p>{{ __('We couldn\'t find an order with that number. Please double-check and try again.') }}</p></section>
        @endif
        <div class="track-tips"><div>{{ icon('receipt', 26) }}<b>{{ __('Where is my order number?') }}</b><p>{{ __('It is on the page after checkout, in your PDF, and under My orders in your account.') }}</p></div><div>{{ icon('refresh-cw', 26) }}<b>{{ __('When does this change?') }}</b><p>{{ __('Each time we confirm, pack or send your parcel, this page shows it at once.') }}</p></div><div>{{ icon('headset', 26) }}<b>{{ __('Need help?') }}</b><p>@if (setting('phone')){{ __('Call us at') }} <a class="link" href="tel:{{ preg_replace('/[^+\d]/', '', setting('phone')) }}">{{ setting('phone') }}</a>@else {{ __('Send us a message from the button below.') }} @endif</p></div></div>
    </div>
</div>
@endsection
