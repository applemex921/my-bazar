@extends('layouts.account', ['heading' => __('Product reviews')])
@section('main')
<div class="acc-head"><h1>{{ __('Product reviews') }}</h1></div>
@forelse ($reviews as $review)<div class="tile" style="margin-bottom:14px"><header>@if ($review->product)<a href="{{ $review->product->url() }}">{{ $review->product->name }}</a>@else {{ __('Product removed') }} @endif<span class="pill {{ $review->is_approved ? 'added' : 'pending' }}">{{ $review->is_approved ? __('Published') : __('Waiting') }}</span></header>@include('partials.stars', ['rating' => $review->rating, 'size' => 16])<p>{{ $review->body }}</p></div>@empty<div class="nothing">{{ icon('star', 54) }}<p>{{ __('No reviews yet') }}</p></div>@endforelse{{ $reviews->links('partials.pager') }}
@endsection
