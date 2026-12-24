@foreach ($cart->lines() as $line)
    @php($product = $line->product)
    @if ($product->is_combo)
        <div class="review-combo" data-line="{{ $product->id }}">
            <div class="review-combo-top"><span class="combo-pill">{{ icon('gift', 14) }} {{ __('COMBO') }}</span><b>{{ $product->name }}</b>
                <span class="mini"><button type="button" data-step="-1" aria-label="{{ __('Less') }}">-</button><i>{{ $line->quantity }}</i><button type="button" data-step="1" aria-label="{{ __('More') }}">+</button></span>
                <button type="button" class="bin" data-remove aria-label="{{ __('Remove') }} {{ $product->name }}">{{ icon('trash-2', 14) }}</button></div>
            @foreach ($product->comboBreakdown($line->quantity) as $part)
                <p><img src="{{ image_url($part['image']) }}" alt="" width="34" height="34">{{ $part['name'] }} × {{ $part['quantity'] }}<b>{{ taka($part['price'], 2) }}</b></p>
            @endforeach
            <p class="review-combo-total">{{ __('Combo Total') }}<b>{{ taka($line->total, 2) }}</b></p>
        </div>
    @else
        <div class="review-line" data-line="{{ $product->id }}">
            <img src="{{ image_url($product->image) }}" alt="" width="56" height="56">
            <div><a href="{{ $product->url() }}">{{ $product->name }}</a><p><span class="hide-phone">{{ __('Qty:') }}</span> <span class="mini"><button type="button" data-step="-1" aria-label="{{ __('Less') }}">-</button><i>{{ $line->quantity }}</i><button type="button" data-step="1" aria-label="{{ __('More') }}">+</button></span> {{ taka($line->total, 2) }}</p></div>
            <button type="button" class="bin" data-remove aria-label="{{ __('Remove') }} {{ $product->name }}">{{ icon('trash-2', 14) }}</button>
        </div>
    @endif
@endforeach
