@extends('layouts.admin')
@section('title', 'Titles & keywords')
@section('sub', 'What Google shows for each page. An empty box means the shop makes the text by itself.')
@section('actions')<form method="post" action="{{ route('admin.seo.fill') }}" data-confirm="Write a description from the text for every page that has none?">@csrf<button class="b soft">{{ icon('pencil', 16) }}Fill empty descriptions</button></form><a class="b soft" href="{{ route('admin.seo') }}">Back to SEO score</a>@endsection
@section('content')
<nav class="tabs wrap">@foreach ($kinds as $key => $label)<a href="{{ route('admin.seo.pages', ['kind' => $key]) }}" @class(['on' => $kind === $key])>{{ $label }}</a>@endforeach</nav>
<form class="filters panel" method="get"><input type="hidden" name="kind" value="{{ $kind }}"><input name="q" type="search" value="{{ $search }}" placeholder="Search" aria-label="Search"><button class="b">Search</button></form>
<form method="post" action="{{ route('admin.seo.pages.save') }}">@csrf<input type="hidden" name="kind" value="{{ $kind }}">
@forelse ($rows as $row)
<section class="panel seo-row"><header><h2><a href="{{ $row->url() }}" target="_blank">{{ App\Support\Seo::name($row) }}</a></h2><label class="tick"><input type="checkbox" name="rows[{{ $row->id }}][is_noindex]" value="1" @checked($row->is_noindex)>Hide from Google</label></header>
    <div class="two-in"><label class="f"><span>SEO title</span><input name="rows[{{ $row->id }}][meta_title]" maxlength="100" data-letters="20-65" value="{{ old("rows.{$row->id}.meta_title", $row->meta_title) }}" placeholder="{{ App\Support\Seo::title($row) }}"></label>
    <label class="f"><span>Main keyword</span><input name="rows[{{ $row->id }}][focus_keyword]" maxlength="100" value="{{ old("rows.{$row->id}.focus_keyword", $row->focus_keyword) }}" placeholder="Like sundarban honey"></label></div>
    <div class="two-in"><label class="f"><span>SEO description</span><textarea name="rows[{{ $row->id }}][meta_description]" rows="2" maxlength="300" data-letters="70-165" placeholder="{{ App\Support\Seo::description($row) }}">{{ old("rows.{$row->id}.meta_description", $row->meta_description) }}</textarea></label>
    <label class="f"><span>Keywords, with commas between them</span><textarea name="rows[{{ $row->id }}][meta_keywords]" rows="2" maxlength="500">{{ old("rows.{$row->id}.meta_keywords", $row->meta_keywords) }}</textarea></label></div>
</section>
@empty<section class="panel"><p class="none">Nothing here yet</p></section>@endforelse
@if ($rows->isNotEmpty())<div class="save-row"><button class="b big">Save all on this page</button></div>@endif
</form>
{{ $rows->links('admin.parts.pager') }}
@endsection
