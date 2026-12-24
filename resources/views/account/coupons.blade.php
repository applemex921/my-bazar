@extends('layouts.account', ['heading' => __('Promo/ Coupon')])
@section('main')
<div class="acc-head"><h1>{{ __('Promo/ Coupon') }}</h1></div>
@if ($applied)<h2 class="table-title">{{ __('Applied') }}</h2><div class="tiles" style="margin-bottom:22px"><div class="tile coupon-tile"><header>{{ $applied->title }}<span class="pill added">{{ __('In your cart') }}</span></header><div class="coupon-code">{{ $applied->code }}</div></div></div>@endif
<h2 class="table-title">{{ __('Available') }}</h2>
@if ($coupons->isEmpty())<div class="nothing">{{ icon('ticket-percent', 54) }}<p>{{ __('No coupon now') }}</p></div>@else<div class="tiles">@foreach ($coupons as $coupon)<div class="tile coupon-tile"><header>{{ $coupon->title }}<span>{{ $coupon->type === 'percent' ? (float) $coupon->value.__('% off') : taka($coupon->value).' '.__('off') }}</span></header><p>@if ($coupon->min_order > 0){{ __('Orders from') }} {{ taka($coupon->min_order) }}. @endif @if ($coupon->max_discount){{ __('Up to') }} {{ taka($coupon->max_discount) }}. @endif {{ $coupon->expires_at ? __('Until').' '.$coupon->expires_at->format('d M Y') : __('No end date') }}</p><div class="coupon-code">{{ $coupon->code }}<button class="link" data-copy="{{ $coupon->code }}">{{ icon('copy', 16) }} {{ __('Copy') }}</button></div></div>@endforeach</div>@endif
@endsection
