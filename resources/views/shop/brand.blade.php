@extends('layouts.shop')
@section('body', 'grey')
@section('content')
<div class="wrap brand-top"><div class="brand-logo"><img src="{{ image_url($brand->logo) }}" alt="{{ $brand->name }}" height="90"></div>
    <div class="brand-text"><h1 class="sr">{{ $brand->name }}</h1><p @class(['clamp' => mb_strlen((string) $brand->description) > 180])>{{ $brand->description }}</p>@if (mb_strlen((string) $brand->description) > 180)<button data-read>{{ __('Read More') }}</button>@endif</div></div>
<h2 class="under">{{ __('Brand Products') }}</h2>
<div class="wrap grid four wide">@forelse ($products as $product)@include('partials.card')@empty<p class="nothing">{{ __('No products yet.') }}</p>@endforelse</div>
<div class="wrap">{{ $products->links('partials.pager') }}</div>
@endsection
