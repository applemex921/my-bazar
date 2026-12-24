@extends('layouts.account', ['heading' => __('Wishlist')])
@section('main')
<div class="acc-head"><h1>{{ __('Wishlist\'s') }}</h1>@if ($products->isNotEmpty())<form method="post" action="{{ route('wish.clear') }}" data-confirm="Remove every product from your wishlist?">@csrf @method('delete')<button class="link red">{{ __('Clear all') }}</button></form>@endif</div>
@if ($products->isEmpty())<div class="nothing">{{ icon('heart', 54) }}<p>{{ __('No Product in Wishlist') }}</p></div>@else<div class="grid">@foreach ($products as $product)<div>@include('partials.card')<form method="post" action="{{ route('wish.toggle', $product) }}" style="text-align:center;padding:8px">@csrf<button class="link red">{{ __('Remove') }}</button></form></div>@endforeach</div>@endif
@endsection
