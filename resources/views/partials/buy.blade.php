@php($inCart = session('cart', [])[$product->id] ?? 0)
@if ($product->is_combo)
    <a class="btn line" href="{{ $product->url() }}">{{ icon('shopping-bag', 17) }}{{ __('View Details') }}</a>
@elseif ($product->stock <= 0)
    <button class="btn line" disabled>{{ __('Out Of Stock') }}</button>
@else
    <div class="buy" data-product="{{ $product->id }}" @if ($inCart) data-has @endif>
        <button class="btn line add">{{ icon('shopping-cart', 17) }}{{ __('Add To Cart') }}</button>
        <div class="stepper"><button data-step="-1" aria-label="{{ __('Less') }}">{{ icon('minus', 15) }}</button><input value="{{ $inCart ?: 1 }}" inputmode="numeric" aria-label="{{ __('Quantity') }}"><button data-step="1" aria-label="{{ __('More') }}">{{ icon('plus', 15) }}</button></div>
    </div>
@endif
