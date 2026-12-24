@extends('layouts.shop')
@section('body', 'grey')
@push('head')
<script type="application/ld+json">{!! App\Support\Seo::json(App\Support\Seo::breadcrumbs([$page->title => $page->url()])) !!}</script>
@if ($faqs->isNotEmpty())<script type="application/ld+json">{!! App\Support\Seo::json(['@@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $faqs->map(fn ($faq) => ['@type' => 'Question', 'name' => $faq->question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq->answer]])->all()]) !!}</script>@endif
@endpush
@section('content')
<div class="page-head"><h1>{{ $page->title }}</h1><nav class="crumbs" aria-label="{{ __('Breadcrumb') }}"><a href="{{ route('home') }}">{{ __('Home') }}</a><span>{{ $page->title }}</span></nav></div>
<div class="wrap narrow"><article class="text panel">{!! $page->content !!}@foreach ($faqs as $faq)<h3>{{ $faq->question }}</h3><p>{!! nl2br(e($faq->answer)) !!}</p>@endforeach</article></div>
@endsection
