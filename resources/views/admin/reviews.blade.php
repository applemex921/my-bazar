@extends('layouts.admin')
@section('title', 'Reviews')
@section('sub', 'A review shows on the site only after you approve it')
@section('content')
<nav class="tabs"><a href="{{ route('admin.reviews') }}" @class(['on' => $waiting])>Waiting</a><a href="{{ route('admin.reviews', ['show' => 'all']) }}" @class(['on' => ! $waiting])>All</a></nav>
@forelse ($reviews as $review)<section class="panel"><header><h2>{{ $review->name }} <small class="muted">{{ $review->rating }} of 5 stars</small></h2><span class="muted">{{ $review->created_at->format('d M Y') }}</span></header><p>{{ $review->body }}</p>@if ($review->images)<div class="shots">@foreach ($review->images as $path)<a href="{{ image_url($path) }}" target="_blank"><img src="{{ image_url($path) }}" alt=""></a>@endforeach</div>@endif<p class="muted">On @if ($review->product)<a href="{{ $review->product->url() }}" target="_blank">{{ $review->product->name }}</a>@else a deleted product @endif</p><div class="row"><form method="post" action="{{ route('admin.reviews.approve', $review) }}">@csrf<button class="b small {{ $review->is_approved ? 'soft' : 'ok' }}">{{ $review->is_approved ? 'Hide' : 'Approve' }}</button></form><form method="post" action="{{ route('admin.reviews.delete', $review) }}" data-confirm="Delete this review?">@csrf @method('delete')<button class="b small danger">Delete</button></form></div></section>@empty<div class="panel none">{{ icon('star', 44) }}<p>No reviews here</p></div>@endforelse
{{ $reviews->links('admin.parts.pager') }}
@endsection
