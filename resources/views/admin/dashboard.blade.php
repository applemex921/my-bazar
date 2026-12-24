@extends('layouts.admin')
@section('title', 'Dashboard')
@section('sub', 'Hello '.auth()->user()->name.', here is how the shop is doing')
@section('actions')@can('reports')@include('admin.parts.range')@endcan @can('products.manage')<a class="b" href="{{ route('admin.products.create') }}">{{ icon('plus', 16) }}Add product</a>@endcan @endsection
@section('content')
@php
    $change = fn ($now, $before) => $before >= 10 ? round(($now - $before) / $before * 100) : null;
    $cards = [
        ['Sales', taka($now->sales), $before->orders >= 3 ? $change($now->sales, $before->sales) : null, 'banknote', 'green'],
        ['Orders', number_format($now->orders), $change($now->orders, $before->orders), 'shopping-bag', 'orange'],
        ['Average order', taka($now->orders ? round($now->sales / $now->orders) : 0), null, 'receipt', 'violet'],
        ['Visitors', number_format($visitors), $change($visitors, $visitorsBefore), 'users', 'blue'],
    ];
@endphp
@if ($defaultPassword)<div class="note warn">{{ icon('key-round', 19) }}<div><b>You still use the first password.</b> Anyone who has the ZIP knows it. <a href="{{ route('admin.me') }}">Change it now</a></div></div>@endif
@can('settings')
@if (! $mailReady)<div class="note warn">{{ icon('mail', 19) }}<div><b>Email is not set up yet.</b> Customers cannot get a new password until then. It is free and needs no SMTP. <a href="{{ route('admin.settings', 'mail') }}">Set it up in 5 minutes</a></div></div>@endif
@if ($demo !== null)
<div class="note plain">{{ icon('info', 19) }}<div>@if ($demo)You are looking at <b>made-up demo orders and visits</b>. Remove them before you start selling.@else New shop? You can fill the charts with made-up orders to see how the panel works.@endif</div><form method="post" action="{{ route('admin.demo') }}">@csrf @if ($demo)<input type="hidden" name="remove" value="1">@endif<button class="b small {{ $demo ? '' : 'soft' }}">{{ $demo ? 'Remove demo data' : 'Add demo data' }}</button></form></div>
@endif
@endcan
@can('reports')
<div class="kpis">@foreach ($cards as [$label, $value, $diff, $image, $tone])<div class="kpi {{ $tone }}"><span>{{ icon($image, 21) }}</span><p>{{ $label }}</p><b>{{ $value }}</b>@if ($diff !== null)<small class="{{ $diff >= 0 ? 'up' : 'down' }}">{{ icon($diff >= 0 ? 'arrow-up' : 'chevron-down', 13) }}{{ $diff >= 0 ? '+' : '' }}{{ $diff }}% <i>from the time before</i></small>@else<small><i>{{ $label === 'Average order' ? 'Sales divided by orders' : 'No earlier data to compare' }}</i></small>@endif</div>@endforeach</div>
@endcan
<div class="todo">
    @foreach ([['pending', 'orders to confirm', 'clipboard-list', route('admin.orders.index', ['status' => 'pending'])], ['payments', 'payments to check', 'wallet', route('admin.orders.index', ['payment' => 'review'])], ['suspicious', 'suspicious orders', 'shield-alert', route('admin.fraud')], ['reviews', 'reviews to approve', 'star', route('admin.reviews')], ['tickets', 'open messages', 'message-circle', route('admin.tickets')]] as [$key, $label, $image, $link])@continue(! isset($todo[$key]))<a href="{{ $link }}" @class(['hot' => $todo[$key] > 0])>{{ icon($image, 19) }}<b>{{ $todo[$key] }}</b>{{ $label }}</a>@endforeach
</div>
@can('reports')
<div class="cols wide-left">
    <section class="panel"><header><h2>Sales by day</h2><span class="live-now"><i></i>{{ $online }} on the site now</span></header><div class="chart" data-chart="{{ json_encode(['kind' => 'line', 'money' => true, 'labels' => array_keys($series), 'series' => [['name' => 'Sales', 'values' => array_column($series, 'sales')]], 'extra' => ['name' => 'Orders', 'values' => array_column($series, 'orders')]]) }}"></div></section>
    <section class="panel"><header><h2>Orders by status</h2></header>@include('admin.parts.bars', ['rows' => collect(App\Models\Order::STATUSES)->mapWithKeys(fn ($label, $key) => [$label => (int) ($statuses[$key] ?? 0)])->all()])</section>
</div>
@endcan
<div class="cols wide-left">
    @can('orders.view')<section class="panel flush"><header><h2>Latest orders</h2><a href="{{ route('admin.orders.index') }}">See all</a></header><div class="scroll"><table><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>When</th></tr></thead><tbody>@forelse ($latest as $order)<tr><td><a class="strong" href="{{ route('admin.orders.show', $order) }}">{{ $order->number }}</a>@include('admin.parts.risk')</td><td>{{ $order->name }}<small>{{ $order->phone }}</small></td><td>{{ taka($order->total) }}</td><td><span class="pill {{ $order->status }}">{{ $order->statusLabel() }}</span></td><td>{{ $order->created_at->diffForHumans(short: true) }}</td></tr>@empty<tr><td colspan="5" class="none">No orders yet</td></tr>@endforelse</tbody></table></div></section>@endcan
    <div>
        @can('reports')<section class="panel"><header><h2>Best sellers</h2></header>@forelse ($best as $row)<div class="mini"><img src="{{ image_url($row->image) }}" alt="" width="42" height="42"><div>{{ $row->name }}<small>{{ $row->sold }} sold</small></div><b>{{ taka($row->sales) }}</b></div>@empty<p class="none">Nothing sold in this time</p>@endforelse</section>@endcan
        @can('products.manage')<section class="panel"><header><h2>Low stock</h2><a href="{{ route('admin.products.index', ['show' => 'low']) }}">See all</a></header>@forelse ($low as $product)<div class="mini"><img src="{{ image_url($product->image) }}" alt="" width="42" height="42"><a href="{{ route('admin.products.edit', $product) }}">{{ $product->name }}</a><b class="pill {{ $product->stock ? 'pending' : 'cancelled' }}">{{ $product->stock ? $product->stock.' left' : 'Out of stock' }}</b></div>@empty<p class="none">All products have enough stock</p>@endforelse</section>@endcan
    </div>
</div>
@endsection
