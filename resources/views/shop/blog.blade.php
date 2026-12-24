@extends('layouts.shop')
@section('title', __('Articles').' | '.setting('site_name'))
@section('description', __('Tips, guides and news from').' '.setting('site_name').'.')
@section('body', 'grey')
@section('content')
<div class="page-head"><h1>{{ __('Articles') }}</h1><nav class="crumbs" aria-label="{{ __('Breadcrumb') }}"><a href="{{ route('home') }}">{{ __('Home') }}</a><span>{{ __('Articles') }}</span></nav></div>
<div class="wrap">
    <div class="posts">@foreach ($posts as $post)<a class="post" href="{{ $post->url() }}">@if ($post->image)<img src="{{ image_url($post->image) }}" alt="" width="480" height="270" loading="lazy">@endif<span><small>{{ $post->created_at->format('d M Y') }}</small><b>{{ $post->title }}</b><i>{{ Str::limit($post->excerpt ?: trim(strip_tags((string) $post->content)), 130) }}</i></span></a>@endforeach</div>
    {{ $posts->links('partials.pager') }}
</div>
@endsection
