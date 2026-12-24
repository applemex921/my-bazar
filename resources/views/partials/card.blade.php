<article class="card">
    <a class="card-image" href="{{ $product->url() }}">
        @if ($product->is_combo)<span class="flag right">{{ __('COMBO') }}</span>@else
            @if ($product->flag)<span class="flag">{{ __($product->flag) }}</span>@endif
            @if ($product->hasDiscount())<span class="save">{{ __('Save') }} {{ $product->savingPercent() }}%</span>@endif
            @if ($product->hasDiscount() && $product->flag !== 'PRE ORDER' && $product->savedAmount() >= 40)<span class="burst"><b>{{ number_format($product->savedAmount()) }}<small>{{ __('tk') }}</small></b>{{ __('DISCOUNT') }}</span>@endif
        @endif
        <img src="{{ image_url($product->image) }}" alt="{{ $product->name }}" width="600" height="600" loading="lazy" decoding="async">
    </a>
    <h3><a href="{{ $product->url() }}">{{ $product->is_combo ? mb_strtoupper($product->name) : $product->name }}</a></h3>
    @include('partials.price')
    @include('partials.buy')
</article>
