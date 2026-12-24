@extends('layouts.shop')
@section('og_type', 'article')
@section('body', 'grey')
@push('head')
<script type="application/ld+json">{!! App\Support\Seo::json(array_filter(['@@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $post->title, 'image' => $post->image ? image_url($post->image) : null, 'datePublished' => $post->created_at->toAtomString(), 'dateModified' => $post->updated_at->toAtomString(), 'author' => ['@type' => 'Organization', 'name' => setting('site_name'), 'url' => url('/')], 'publisher' => ['@id' => url('/').'#shop'], 'mainEntityOfPage' => $post->url()])) !!}</script>
<script type="application/ld+json">{!! App\Support\Seo::json(App\Support\Seo::breadcrumbs(['Articles' => route('blog'), $post->title => $post->url()])) !!}</script>
@endpush
@section('content')
<div class="page-head"><h1>{{ $post->title }}</h1><nav class="crumbs" aria-label="{{ __('Breadcrumb') }}"><a href="{{ route('home') }}">{{ __('Home') }}</a><a href="{{ route('blog') }}">{{ __('Articles') }}</a><span>{{ $post->title }}</span></nav></div>
<div class="wrap narrow"><article class="text panel">@if ($post->image)<p><img src="{{ image_url($post->image) }}" alt="{{ $post->title }}"></p>@endif<p><small>{{ $post->created_at->format('d M Y') }}</small></p>{!! $post->content !!}</article></div>
@endsection
