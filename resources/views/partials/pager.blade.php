@if ($paginator->total() > 0)
<div class="pager">
    @if ($paginator->hasPages())
        <nav aria-label="{{ __('Pages') }}">
            @if ($paginator->onFirstPage())<span class="off">‹</span>@else<a href="{{ $paginator->previousPageUrl() }}" aria-label="{{ __('Previous') }}">‹</a>@endif
            @foreach ($elements as $element)
                @if (is_string($element))<span class="off">{{ $element }}</span>@endif
                @if (is_array($element))@foreach ($element as $number => $url)@if ($number === $paginator->currentPage())<span class="on" aria-current="page">{{ $number }}</span>@else<a href="{{ $url }}">{{ $number }}</a>@endif @endforeach @endif
            @endforeach
            @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" aria-label="{{ __('Next') }}">›</a>@else<span class="off">›</span>@endif
        </nav>
    @endif
    <p>{{ __('Showing') }} {{ $paginator->firstItem() }} - {{ $paginator->lastItem() }} {{ __('of') }} {{ $paginator->total() }} {{ __('results') }}</p>
</div>
@endif
