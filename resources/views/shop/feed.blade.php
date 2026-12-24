{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0"><channel>
<title>{{ setting('site_name') }}</title><link>{{ url('/') }}</link><description>{{ setting('seo_description') }}</description>
@foreach ($products as $product)
<item><g:id>{{ $product->id }}</g:id><g:title>{{ Str::limit($product->name, 147) }}</g:title><g:description>{{ Str::limit(trim(html_entity_decode(strip_tags((string) ($product->description ?: $product->short_description ?: $product->name)))), 4900) }}</g:description><g:link>{{ $product->url() }}</g:link><g:image_link>{{ image_url($product->image) }}</g:image_link><g:availability>{{ $product->available() > 0 ? 'in_stock' : 'out_of_stock' }}</g:availability><g:condition>new</g:condition><g:price>{{ number_format($product->hasDiscount() ? $product->compare_price : $product->price, 2, '.', '') }} BDT</g:price>@if ($product->hasDiscount())<g:sale_price>{{ number_format($product->price, 2, '.', '') }} BDT</g:sale_price>@endif @if ($product->brand)<g:brand>{{ $product->brand->name }}</g:brand>@endif @if ($product->sku)<g:mpn>{{ $product->sku }}</g:mpn>@else<g:identifier_exists>no</g:identifier_exists>@endif @if ($product->categories->first())<g:product_type>{{ $product->categories->first()->name }}</g:product_type>@endif</item>
@endforeach
</channel></rss>
