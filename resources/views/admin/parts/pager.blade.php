@if ($paginator->hasPages())
<nav class="pager" aria-label="Pages">@if ($paginator->onFirstPage())<span>Back</span>@else<a href="{{ $paginator->previousPageUrl() }}">Back</a>@endif
@isset($elements)@foreach ($elements as $element)@if (is_string($element))<span>{{ $element }}</span>@else @foreach ($element as $number => $url)@if ($number === $paginator->currentPage())<b>{{ $number }}</b>@else<a href="{{ $url }}">{{ $number }}</a>@endif @endforeach @endif @endforeach @endisset
@if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}">Next</a>@else<span>Next</span>@endif</nav>
@endif
