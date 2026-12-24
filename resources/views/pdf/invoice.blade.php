@php
    use App\Models\Order;

    $main = setting('color_main', '#e88327');
    $dark = setting('color_dark', '#06231e');
    $logo = (string) setting('logo');
    $file = public_path($logo);
    $canShow = $logo && is_file($file) && (str_ends_with($logo, '.svg') || str_ends_with($logo, '.jpg') || extension_loaded('gd'));
    $closed = $order->isClosed();
    [$title, $stamp, $ink] = match (true) {
        $closed => [__('Order ').strtolower($order->statusLabel()), strtoupper($order->statusLabel()), '#a5141a'],
        $order->status === 'pending' => [__('Order received'), __('RECEIVED'), '#8f4c08'],
        $order->status === 'delivered' => [__('Order delivered'), __('DELIVERED'), '#157f45'],
        default => [__('Order confirmation'), __('CONFIRMED'), '#157f45'],
    };
    $track = route('track', ['number' => $order->number]);
    $sums = array_filter([
        [__('Sub total'), $order->subtotal],
        [__('Delivery cost'), $order->shipping],
        $order->discount > 0 ? [__('Discount').($order->coupon_code ? " ({$order->coupon_code})" : ''), -$order->discount] : null,
        $order->paid_amount > 0 ? [__('Total'), $order->total] : null,
        $order->paid_amount > 0 ? [__('Paid'), -$order->paid_amount] : null,
    ]);
    $label = 'font-size:7.5pt;color:#76817e;letter-spacing:0.3mm';
    $card = 'background:#f6f8f7;padding:4.5mm 5mm;vertical-align:top;border-top:0.8mm solid '.$main;
@endphp
<html><head><style>
body{font-family:opensans;font-size:9.5pt;color:#1d2322;line-height:1.5}table{border-collapse:collapse;width:100%}td,th{vertical-align:top;text-align:left}.small{font-size:8.5pt;color:#5d6664}.r{text-align:right}
</style></head><body>
<table style="background:{{ $dark }}"><tr>
    <td style="padding:10mm 0 9mm 14mm;width:52%;vertical-align:middle">
        <table style="width:auto"><tr><td style="background:#ffffff;padding:3mm 4.5mm;border-radius:2mm">@if ($canShow)<img src="{{ $file }}" style="height:13mm">@else<span style="font-size:18pt;font-weight:bold;color:{{ $main }}">{{ setting('site_name') }}</span>@endif</td></tr></table>
    </td>
    <td class="r" style="padding:10mm 14mm 9mm 0;vertical-align:middle;color:#ffffff"><div style="font-size:19pt;font-weight:bold">{{ $title }}</div><div style="font-size:9pt;color:#d5e0dc">{{ __('No.') }} <span style="font-size:11.5pt;font-weight:bold;color:#ffffff">{{ $order->number }}</span></div><div style="font-size:9pt;color:#d5e0dc">{{ $order->created_at->format('d F Y, h:i A') }}</div></td>
</tr></table>
<div style="height:1.6mm;background:{{ $main }}"></div>
<div style="padding:8mm 14mm 0 14mm">
<table><tr>
    <td style="vertical-align:middle"><div style="font-size:13pt;font-weight:bold">@if ($closed){{ $title }}@else {{ __('Thank you,') }} {{ $order->name }}!@endif</div>
        <div style="color:#5d6664">@if ($closed){{ __('Nothing more will be sent for this order.') }}@elseif ($order->status === 'pending'){{ __('We have your order and will call you soon to confirm it.') }}@elseif ($order->status === 'delivered'){{ __('Your parcel has reached you. We hope to see you again.') }}@else {{ __('Your order is confirmed. Now:') }} <b>{{ $order->statusLabel() }}</b>.@endif @if (! $closed && $order->status !== 'delivered' && $order->estimated_delivery)<br>{{ __('Expected delivery:') }} <b style="color:#1d2322">{{ $order->estimated_delivery->format('l, d F Y') }}</b>@endif</div></td>
    <td style="width:48mm;vertical-align:middle;text-align:right"><table style="width:auto" align="right"><tr><td style="border:0.7mm solid {{ $ink }};color:{{ $ink }};font-size:12pt;font-weight:bold;padding:2mm 5mm;letter-spacing:0.6mm;text-align:center">{{ $stamp }}</td></tr></table></td>
</tr></table>
<table style="margin-top:7mm"><tr>
    <td style="{{ $card }};width:{{ $order->billing ? '32%' : '49%' }}"><div style="{{ $label }}">{{ __('DELIVER TO') }}</div><b style="font-size:10.5pt">{{ $order->name }}</b><br>{{ $order->phone }}<br>{{ $order->fullAddress() }}</td><td style="width:2%"></td>
    @if ($order->billing)<td style="{{ $card }};width:32%"><div style="{{ $label }}">{{ __('BILL TO') }}</div><b style="font-size:10.5pt">{{ $order->billing['name'] ?? '' }}</b><br>{{ $order->billing['phone'] ?? '' }}<br>{{ implode(', ', array_filter([$order->billing['address'] ?? null, $order->billing['district'] ?? null])) }}</td><td style="width:2%"></td>@endif
    <td style="{{ $card }}"><div style="{{ $label }}">{{ __('PAYMENT') }}</div><b style="font-size:10.5pt">{{ $order->paymentLabel() }}</b><br>{{ __(Order::PAYMENT_STATUSES[$order->payment_status] ?? $order->payment_status) }}@if ($order->courier)<br>{{ __('Courier:') }} {{ $order->courier }} {{ $order->courier_tracking }}@endif</td>
</tr></table>
<table style="margin-top:8mm">
    <thead><tr>@foreach ([['#', 'width:9mm', ''], [__('Product'), '', ''], [__('Price'), 'width:29mm', 'r'], [__('Qty'), 'width:15mm', 'r'], [__('Total'), 'width:33mm', 'r']] as [$text, $width, $side])<th class="{{ $side }}" style="background:{{ $dark }};color:#ffffff;font-size:8.5pt;padding:2.8mm 3mm;{{ $width }}">{{ $text }}</th>@endforeach</tr></thead>
    <tbody>@foreach ($order->items as $item)@php($cell = 'padding:3mm;border-bottom:0.2mm solid #e3e8e6;'.($loop->even ? 'background:#f9fbfa;' : ''))<tr><td style="{{ $cell }}color:#76817e">{{ $loop->iteration }}</td><td style="{{ $cell }}"><b>{{ $item->name }}</b>@if ($item->combo)<br><span class="small">{{ collect($item->combo)->map(fn ($part) => $part['name'].' × '.$part['quantity'])->implode(', ') }}</span>@endif</td><td class="r" style="{{ $cell }}">{{ taka($item->price, 2) }}</td><td class="r" style="{{ $cell }}">{{ $item->quantity }}</td><td class="r" style="{{ $cell }}"><b>{{ taka($item->price * $item->quantity, 2) }}</b></td></tr>@endforeach</tbody>
</table>
<table style="margin-top:6mm;page-break-inside:avoid"><tr>
    <td style="width:54%;padding-right:9mm">
        <table><tr><td style="width:29mm"><barcode code="{{ $track }}" type="QR" class="barcode" size="0.85" error="M" disableborder="1" color="{{ $dark }}" /></td><td style="vertical-align:middle"><b>{{ __('Follow your parcel') }}</b><div class="small">{{ __('Point your phone camera at this code to see where your parcel is now. Or open') }} <a href="{{ $track }}" style="color:#5d6664">{{ preg_replace('~^https?://~', '', route('track')) }}</a> {{ __('and write') }} <b>{{ $order->number }}</b>.</div></td></tr></table>
        @if ($order->notes)<br><div><span style="{{ $label }}">{{ __('YOUR NOTE') }}</span><br>{{ $order->notes }}</div>@endif
    </td>
    <td><table>@foreach ($sums as [$text, $amount])<tr><td style="padding:1.5mm 3mm;color:#5d6664">{{ $text }}</td><td class="r" style="padding:1.5mm 3mm">{{ $amount < 0 ? '-' : '' }}{{ taka(abs($amount), 2) }}</td></tr>@endforeach
        <tr><td style="background:{{ $dark }};color:#ffffff;padding:3.2mm 3mm;font-size:11pt;font-weight:bold">{{ $closed || $order->paid_amount <= 0 ? __('Total') : ($order->due() > 0 ? __('To pay') : __('Fully paid')) }}</td><td class="r" style="background:{{ $dark }};color:#ffffff;padding:3.2mm 3mm;font-size:13pt;font-weight:bold">{{ taka($closed || $order->paid_amount <= 0 ? $order->total : $order->due(), 2) }}</td></tr>
        @if (! $closed && $order->paid_amount <= 0)<tr><td colspan="2" class="r small" style="padding:1.5mm 3mm">{{ $order->payment_method === 'cod' ? __('Please pay when the parcel arrives') : __('Not paid yet') }}</td></tr>@endif
    </table></td>
</tr></table>
<table style="margin-top:9mm;border-top:0.2mm solid #dfe5e2;page-break-inside:avoid"><tr><td style="padding-top:4mm;width:50%" class="small"><b style="color:#1d2322">{{ __('When the parcel arrives') }}</b><br>{{ __('Please open and check it in front of the delivery person. Keep this paper if you need to return or exchange something.') }}</td><td style="padding-top:4mm" class="r small"><b style="color:#1d2322">{{ setting('site_name') }}</b><br>{{ implode(', ', array_filter([setting('address')])) }}<br>{{ implode('  |  ', array_filter([setting('phone'), setting('email')])) }}</td></tr></table>
</div></body></html>
