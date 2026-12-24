@extends('layouts.account', ['heading' => __('My orders')])
@section('main')
<div class="acc-head"><h1>{{ __('My orders') }}</h1></div>
@include('account.orders-table'){{ $orders->links('partials.pager') }}
@endsection
