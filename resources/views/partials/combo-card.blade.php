<article class="combo-card">
    <a class="card-image" href="{{ $product->url() }}">
        @if ($product->hasDiscount())<span class="combo-save">{{ __('Save') }} {{ $product->savingPercent(1) }}%</span>@endif
        <span class="combo-flag">{{ __('Combo Offer') }}</span>
        <img src="{{ image_url($product->image) }}" alt="{{ $product->name }}" width="600" height="600" loading="lazy" decoding="async">
    </a>
    <div>
        <h3><a href="{{ $product->url() }}">{{ $product->name }}</a></h3>
        <p class="price"><b>{{ taka($product->price, 2) }}</b>@if ($product->hasDiscount())<s>{{ taka($product->compare_price, 2) }}</s>@endif</p>
        <a class="btn" href="{{ $product->url() }}">{{ __('View Details') }}</a>
    </div>
</article>
