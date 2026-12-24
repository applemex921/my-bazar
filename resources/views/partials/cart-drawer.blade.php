<div class="drawer-head"><b>{{ __('SHOPPING CART') }}</b><button data-close>{{ __('Close') }} {{ icon('arrow-right', 18) }}</button></div>
<div class="lines">
    @forelse ($cart->lines() as $line)
        <div @class(['cart-line', 'combo' => $line->product->is_combo]) data-line="{{ $line->product->id }}">
            <a href="{{ $line->product->url() }}" class="line-image">@if ($line->product->is_combo){{ icon('gift', 28) }}@else<img src="{{ image_url($line->product->image) }}" alt="" width="56" height="56">@endif</a>
            <div>
                <a href="{{ $line->product->url() }}">{{ Str::limit($line->product->name, 34) }}</a>
                @if ($line->product->is_combo)<small>{{ __('COMBO DEAL ·') }} {{ $line->product->comboItems->sum('quantity') }} {{ __('items') }}</small>@endif
                <p><span class="mini"><button data-step="-1" aria-label="{{ __('Less') }}">-</button><i>{{ $line->quantity }}</i><button data-step="1" aria-label="{{ __('More') }}">+</button></span> × {{ taka($line->product->price, 2) }} = <b>{{ taka($line->total, 2) }}</b></p>
            </div>
            <button data-remove aria-label="{{ __('Remove') }} {{ $line->product->name }}">{{ icon('x', 24) }}</button>
        </div>
    @empty
        <div class="empty">{{ icon('shopping-cart', 54) }}<p>{{ __('Your cart is empty') }}</p><button class="btn" data-close>{{ __('Continue shopping') }}</button></div>
    @endforelse
</div>
<div class="drawer-end">
    @if ($suggested->isNotEmpty())
        <div class="also"><h4>{{ __('You May Also Like') }}</h4><span><button data-also="-1" aria-label="{{ __('Back') }}">{{ icon('chevron-left', 16) }}</button><button data-also="1" aria-label="{{ __('Next') }}">{{ icon('chevron-right', 16) }}</button></span></div>
        <div class="also-row">@foreach ($suggested as $product)
            <div class="also-card"><img src="{{ image_url($product->image) }}" alt="" width="70" height="70" loading="lazy"><div><a href="{{ $product->url() }}">{{ Str::limit($product->name, 42) }}</a><p>{{ taka($product->price, 2) }}@if ($product->hasDiscount()) <s>{{ taka($product->compare_price, 2) }}</s>@endif</p><button data-add="{{ $product->id }}">{{ icon('plus', 13) }} {{ __('Add') }}</button></div></div>
        @endforeach</div>
    @endif
    <p class="drawer-total">{{ __('Total:') }} <b>{{ taka($cart->subtotal(), 2) }}</b></p>
    <a @class(['btn', 'big', 'off' => $cart->count() === 0]) href="{{ $cart->count() ? route('checkout') : '#' }}">{{ __('CHECKOUT') }}</a>
</div>
