@extends('layouts.admin')
@section('title', 'Words on the shop')
@section('sub', 'Every button, heading and message. Change any of them, on phones and computers alike.')
@section('content')
<div class="tabs wrap">@foreach (App\Support\Words::PAGES as $key => [$name])<a href="{{ route('admin.words', ['page' => $key]) }}" @class(['on' => $search === '' && $page === $key])>{{ $name }}@if ($counts[$key] ?? 0) ({{ $counts[$key] }})@endif</a>@endforeach</div>
<div class="note plain">{{ icon('info', 19) }}<div>An empty box keeps the word as it is. Write one dash (<b>-</b>) to hide it. Product names, menus, banners and pages have their own places in the menu.</div></div>
<form class="panel filters" action="{{ route('admin.words') }}"><input type="search" name="q" value="{{ $search }}" placeholder="Find a word in all pages, like Add To Cart" aria-label="Find a word" maxlength="80"><button class="b">Search</button></form>
<form class="panel" method="post" action="{{ route('admin.words.save') }}">@csrf
    @forelse ($words as $word)
        <label class="word"><span>{{ $word }}</span><input name="words[{{ md5($word) }}]" maxlength="500" value="{{ old('words.'.md5($word), $changed[$word] ?? '') }}" placeholder="{{ $word }}" @class(['changed' => isset($changed[$word])])></label>
    @empty
        <p class="none">Nothing was found for "{{ $search }}".</p>
    @endforelse
    @if ($words)<div class="save-row"><button class="b big">Save words</button></div>@endif
</form>
@endsection
