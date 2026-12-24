@forelse ($products as $product)
    <a href="{{ $product->url() }}"><img src="{{ image_url($product->image) }}" alt="" width="50" height="50"><span>{{ $product->name }}<b>{{ taka($product->price) }}@if ($product->hasDiscount())<s>{{ taka($product->compare_price, 2) }}</s>@endif</b><small>{{ $product->brand?->name }}</small></span></a>
@empty
    <p class="none">{{ icon('search', 26) }}{{ __('No products found for "') }}{{ $text }}"<small>{{ __('Try different keywords or check spelling') }}</small></p>
@endforelse
