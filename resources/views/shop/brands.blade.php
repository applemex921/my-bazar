@extends('layouts.shop')
@section('title', __('All Brands').' | '.setting('site_name'))
@section('description', __('All the food brands in our shop on one page. Pick a brand to see its honey, oil, ghee, gurr, dates, spices and more with prices.'))
@section('body', 'grey')
@section('content')
<div class="wrap crumbs-row"><h1>{{ __('Our Brands') }}</h1><nav class="crumbs" aria-label="{{ __('Breadcrumb') }}"><a href="{{ route('home') }}">{{ __('Home') }}</a><span>{{ __('Brands') }}</span></nav></div>
<div class="wrap grid brand-grid">@foreach ($brands as $brand)<a class="brand-tile" href="{{ $brand->url() }}"><img src="{{ image_url($brand->logo) }}" alt="{{ $brand->name }}" height="80" loading="lazy"><small>{{ $brand->products_count }} {{ __('products') }}</small></a>@endforeach</div>
@endsection
