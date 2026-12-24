@extends('layouts.account', ['heading' => __('Dashboard')])
@section('main')
<div class="stats">@foreach ($stats as [$label, $value, $image])<div class="stat"><div><b>{{ $value }}</b>{{ $label }}</div>{{ icon(['bag' => 'shopping-bag', 'box' => 'package', 'basket' => 'shopping-cart', 'heart' => 'heart', 'taka' => 'banknote', 'chat' => 'headset'][$image], 24) }}</div>@endforeach</div>
<div class="acc-bar"><h2>{{ __('Recent orders') }}</h2><a href="{{ route('account.orders') }}">{{ __('All orders') }}</a></div>
@include('account.orders-table')
<div class="acc-bar"><h2>{{ __('Wishlist items') }}</h2><a href="{{ route('account.wishlist') }}">{{ __('View more') }}</a></div>
@if ($wishlist->isEmpty())<div class="nothing" style="padding:34px">{{ __('No Product in Wishlist') }}</div>@else<div class="grid">@foreach ($wishlist as $product)@include('partials.card')@endforeach</div>@endif
@endsection
