<p class="price"><b>{{ taka($product->price) }}</b>@if ($product->hasDiscount())<s>{{ taka($product->compare_price) }}</s>@endif</p>
