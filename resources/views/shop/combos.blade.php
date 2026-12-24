@extends('layouts.shop')
@section('title', __('Combo Deals').' | '.setting('site_name'))
@section('description', __('Combo packs of gurr, honey, ghee and more that cost less than buying each product alone. Cash on delivery all over Bangladesh.'))
@section('body', 'pale')
@section('content')
<div class="wrap crumbs-row"><h1>{{ __('Combo Products') }}</h1><nav class="crumbs" aria-label="{{ __('Breadcrumb') }}"><a href="{{ route('home') }}">{{ __('Home') }}</a><span>{{ __('Combo Products') }}</span></nav></div>
<div class="wrap grid combo-grid">@forelse ($products as $product)@include('partials.combo-card')@empty<p class="nothing">{{ __('No combo deals now.') }}</p>@endforelse</div>
<div class="wrap">{{ $products->links('partials.pager') }}</div>
@endsection
