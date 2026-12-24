@extends('layouts.shop')
@section('og_type', 'product')
@section('body', 'light')
@php($available = $product->available())
@push('head')
<script type="application/ld+json">{!! App\Support\Seo::json($schema) !!}</script>
<script type="application/ld+json">{!! App\Support\Seo::json(App\Support\Seo::breadcrumbs(($product->categories->first() ? [$product->categories->first()->name => $product->categories->first()->url()] : []) + [$product->name => $product->url()])) !!}</script>
@endpush
@section('content')
<div class="wrap crumbs-row"><nav class="crumbs" aria-label="{{ __('Breadcrumb') }}"><a href="{{ route('home') }}">{{ __('Home') }}</a><a href="{{ $product->is_combo ? route('combos') : route('products') }}">{{ $product->is_combo ? __('Combos') : __('Products') }}</a><span>{{ $product->name }}</span></nav></div>
<section class="wrap product">
    <div class="gallery">
        <div class="thumbs">
            <button aria-label="{{ __('Previous picture') }}">{{ icon('chevron-up', 20) }}</button>
            <div>@foreach (collect([$product->image])->concat($product->images->pluck('path'))->filter() as $path)<button @class(['thumb', 'on' => $loop->first]) aria-label="{{ __('Picture') }} {{ $loop->iteration }}"><img src="{{ image_url($path) }}" alt="" width="82" height="82">{{ icon('check', 17) }}</button>@endforeach</div>
            <button aria-label="{{ __('Next picture') }}">{{ icon('chevron-down', 20) }}</button>
        </div>
        <div class="big"><div class="big-image"><img src="{{ image_url($product->image) }}" alt="{{ $product->image_alt ?: $product->name }}" width="600" height="600" fetchpriority="high"></div></div>
    </div>
    <div class="product-info">
        <h1>{{ $product->name }}</h1>
        @if ($reviews->isNotEmpty())<a class="rate" href="#reviews" data-reviews>@include('partials.stars', ['rating' => $average, 'size' => 17]) {{ $average }} ({{ $reviews->count() }} {{ $reviews->count() === 1 ? __('review') : __('reviews') }})</a>@endif
        <p class="price"><b>{{ taka($product->price) }}</b>@if ($product->hasDiscount())<s>{{ taka($product->compare_price) }}</s><span class="save">{{ __('Save') }} {{ $product->savingPercent() }}%</span>@endif</p>
        @if ($product->short_description)<p class="short">{{ $product->short_description }}</p>@endif
        @if ($product->is_combo && $product->comboItems->isNotEmpty())
            <div class="combo-parts"><h3>{{ icon('gift', 18) }}{{ __('What is in this combo') }}</h3>
                @foreach ($product->comboItems as $part)@if ($part->product)<p><img src="{{ image_url($part->product->image) }}" alt="" width="42" height="42"><a href="{{ $part->product->url() }}">{{ $part->product->name }} × {{ $part->quantity }}</a><b>{{ taka($part->product->price * $part->quantity) }}</b></p>@endif @endforeach
            </div>
        @endif
        @if ($available > 0)
            <p @class(['stock in', 'hide-phone' => ! setting('phone_stock')])>{{ icon('circle-check', 16) }} {{ $product->flag === 'PRE ORDER' ? __('Pre order open') : ($available <= (int) setting('low_stock', 10) ? __('Only :n left', ['n' => $available]) : __('In stock')) }}</p>
            <div class="quantity">{{ __('Quantity') }}<i class="only-phone">:</i> <div class="counter"><button data-by="-1" aria-label="{{ __('Less') }}">{{ icon('minus', 16) }}</button><input id="quantity" value="1" max="{{ min(99, $available) }}" inputmode="numeric" aria-label="{{ __('Quantity') }}"><button data-by="1" aria-label="{{ __('More') }}">{{ icon('plus', 16) }}</button></div></div>
        @else
            <p class="stock out">{{ icon('circle-x', 16) }} {{ __('Out of stock') }}</p>
        @endif
        <div class="actions">
            @if ($available > 0)
                <button class="btn" data-put="{{ $product->id }}">{{ icon('shopping-cart', 18, 'hide-phone') }}{{ icon('shopping-bag', 17, 'only-phone') }}{{ __('ADD TO CART') }}</button>
                <button class="btn dark" data-buy="{{ $product->id }}" data-exact>{{ icon('shopping-bag', 18, 'hide-phone') }}{{ __('BUY NOW') }}</button>
            @endif
            @if (setting('whatsapp'))<a class="btn green" rel="noopener" target="_blank" href="https://wa.me/{{ preg_replace('/\D/', '', setting('whatsapp')) }}?text={{ rawurlencode(__('I want to order:').' '.$product->name.' ('.$product->url().')') }}">{{ icon('whatsapp', 19) }}{{ __('Order On WhatsApp') }}</a>@endif
            @if (setting('phone'))<a class="btn navy" href="tel:{{ preg_replace('/[^+\d]/', '', setting('phone')) }}">{{ icon('phone', 18) }}{{ __('Call For Order') }}</a>@endif
        </div>
        <button @class(['wish', 'on' => $wished, 'hide-phone' => ! setting('phone_wish')]) data-wish="{{ route('wish.toggle', $product) }}" data-login="{{ route('login') }}">{{ icon('heart', 20) }}{{ __('Wishlist') }}</button>
        @if ($product->brand)<a class="brand-box" href="{{ $product->brand->url() }}"><img src="{{ image_url($product->brand->logo) }}" alt="" height="46"><span><small>{{ __('Brand') }}</small><b>{{ $product->brand->name }}</b></span></a>@endif
    </div>
</section>

<section class="wrap tabs" id="reviews">
    <div class="tab-heads" role="tablist"><button class="on" role="tab" aria-selected="true">{{ __('Description') }}</button><button role="tab" aria-selected="false">{{ __('Customer Reviews (') }}{{ $reviews->count() }})</button></div>
    <div class="tab text" role="tabpanel"><h2>{{ __('Product Details') }}</h2>{!! $product->description !!}</div>
    <div class="tab review-area" role="tabpanel" hidden>
        <div>
            <div class="score-phone only-phone">
                <p><b>{{ number_format($average, 1) }}</b><span>{{ __('Average Rating') }}<br>@include('partials.stars', ['rating' => $average, 'size' => 14]) <small>({{ $reviews->count() }} {{ __('Reviews') }})</small></span></p>
                <p><strong>{{ number_format($reviews->isEmpty() ? 0 : $reviews->where('rating', '>=', 4)->count() / $reviews->count() * 100, 2) }}%</strong>{{ __('Recommended') }} <small>({{ $reviews->where('rating', '>=', 4)->count() }} {{ __('of') }} {{ $reviews->count() }})</small></p>
                @foreach ([5, 4, 3, 2, 1] as $star)@php($share = $reviews->isEmpty() ? 0 : round($reviews->where('rating', $star)->count() / $reviews->count() * 100))<p class="score-row">@include('partials.stars', ['rating' => $star, 'size' => 13])<i><u style="width:{{ $share }}%"></u></i>{{ $share }}%</p>@endforeach
            </div>
            <div class="score"><b>{{ number_format($average, 1) }}</b><div>@include('partials.stars', ['rating' => $average])<br><small>{{ $reviews->count() }} {{ $reviews->count() === 1 ? __('review') : __('reviews') }}</small></div>
                <div class="bars">@foreach ([5, 4, 3, 2, 1] as $star)@php($share = $reviews->where('rating', $star)->count())<p>{{ $star }} ★ <i><u style="width:{{ $reviews->isEmpty() ? 0 : $share / $reviews->count() * 100 }}%"></u></i>{{ $share }}</p>@endforeach</div></div>
            @forelse ($reviews as $review)
                <article class="review"><header><i>{{ mb_strtoupper(mb_substr($review->name, 0, 1)) }}</i><div><b>{{ $review->name }}</b><small>{{ $review->created_at->format('d M Y') }}</small></div>@include('partials.stars', ['rating' => $review->rating, 'size' => 16])</header><p>{{ $review->body }}</p>
                    @if ($review->images)<div class="review-images">@foreach ($review->images as $path)<a href="{{ image_url($path) }}" target="_blank"><img src="{{ image_url($path) }}" alt="Picture from {{ $review->name }}" loading="lazy"></a>@endforeach</div>@endif</article>
            @empty<p>{{ __('No reviews yet. Be the first to write one.') }}</p>@endforelse
        </div>
        <form method="post" action="{{ route('review', $product->id) }}" enctype="multipart/form-data">
            @csrf
            <h2 class="under" style="margin-top:0;font-size:19px">{{ __('Submit Your Review') }}</h2>
            <p class="only-phone review-note">{{ __('Your email address will not be published. Required fields are marked *') }}</p>
            <p class="only-phone upload-name">{{ __('Upload Images (Optional)') }}</p>
            <label class="drop"><input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple data-max="3">{{ icon('cloud-upload', 34) }}<br><b class="hide-phone">{{ __('Drag & drop pictures here, or click to choose (3 max)') }}</b><b class="only-phone">{{ __('Drag & Drop Images Here') }}</b><b class="only-phone">{{ __('or click to browse files ( 3 max )') }}</b><span></span></label>
            @guest<label class="field"><span>{{ __('Your name') }} <em>*</em></span><input name="name" required maxlength="100" value="{{ old('name') }}"></label>@endguest
            <label class="field rating-field"><span class="hide-phone">{{ __('Rating') }} <em>*</em></span><span class="only-phone">{{ __('Your Rating:') }}</span><select name="rating" required><option value="">{{ __('Select rating') }}</option>@foreach ([5 => __('Excellent'), 4 => __('Good'), 3 => __('Average'), 2 => __('Poor'), 1 => __('Very bad')] as $value => $word)<option value="{{ $value }}" @selected(old('rating') == $value)>{{ $value }} ★ {{ $word }}</option>@endforeach</select></label>
            <label class="field body-field"><span class="hide-phone">{{ __('Your review') }} <em>*</em></span><span class="only-phone">{{ __('Write your opinion about the product') }}</span><textarea name="body" placeholder="{{ __('Write Your Review Here...') }}" rows="5" required maxlength="2000">{{ old('body') }}</textarea></label>
            <button class="btn dark big">{{ __('SUBMIT REVIEW') }}</button>
        </form>
    </div>
</section>
@if ($related->isNotEmpty())
<section class="wrap block related"><div class="head"><h2>{{ __('Related Products') }}</h2><a href="{{ $product->categories->first()?->url() ?? route('products') }}">{{ __('More Products') }} {{ icon('arrow-right', 18) }}</a></div>
    <div class="carousel cards" data-carousel data-auto="4500" data-dots><div class="track">@foreach ($related as $product)@include('partials.card')@endforeach</div></div></section>
@endif
@endsection
