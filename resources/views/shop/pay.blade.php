@extends('layouts.shop')
@section('title', __('Pay for order').' '.$order->number.' | '.setting('site_name'))
@section('private', '1')
@section('body', 'grey')
@section('content')
@php($amount = round($order->advanceDue() - $order->paid_amount, 2))
<div class="wrap"><div @class(['sign small', 'sign-bank' => $manual?->accounts !== null])>
    <div class="sign-head">{{ icon($manual ? ($manual->accounts !== null ? 'landmark' : 'smartphone') : 'credit-card', 30) }}<h1>{{ __('Pay') }} {{ taka($amount, 2) }}</h1><p>{{ __('Order') }} {{ $order->number }}{{ __(', total') }} {{ taka($order->total, 2) }}</p></div>
    @if ($manual)
        @php($isBank = $manual->accounts !== null)
        <form method="post" enctype="multipart/form-data" action="{{ App\Http\Controllers\CheckoutController::link('order.bkash', $order) }}">@csrf
        @if ($isBank)
            <p class="label">{{ __('1. Send') }} {{ taka($amount, 2) }} {{ __('to one of these accounts, and tick it') }}</p>
            <div class="accounts">@foreach ($manual->accounts as $account)
                <label class="bank-card"><input type="radio" name="bank_account_id" value="{{ $account->id }}" required @checked((int) old('bank_account_id', $manual->accounts->count() === 1 ? $account->id : 0) === $account->id)>
                    <span class="account-top">@if ($account->logo)<img src="{{ image_url($account->logo) }}" alt="" height="26">@else{{ icon($account->kind === 'card' ? 'credit-card' : 'landmark', 22) }}@endif<b>{{ $account->bank_name }}</b><small>{{ __(App\Models\BankAccount::KINDS[$account->kind] ?? '') }}</small></span>
                    <span class="account-number">{{ $account->shownNumber() }}<button type="button" class="link" data-copy="{{ $account->number }}">{{ __('Copy') }}</button></span>
                    <span class="account-more"><span>{{ __('Name') }} <b>{{ $account->account_name }}</b></span>@if ($account->branch)<span>{{ __('Branch') }} <b>{{ $account->branch }}</b></span>@endif @if ($account->routing)<span>{{ __('Routing') }} <b>{{ $account->routing }}</b></span>@endif</span>
                    @if ($account->note)<span class="account-note">{{ $account->note }}</span>@endif
                </label>@endforeach</div>
            @if ($manual->instructions)<div class="text">@foreach (array_filter(array_map('trim', explode("\n", $manual->instructions))) as $line)<p>{{ $line }}</p>@endforeach</div>@endif
            <p class="hint">{{ __('Write') }} <b>{{ $order->number }}</b> {{ __('as the reference, if your bank asks for one.') }}</p>
            <p class="label">{{ __('2. Tell us about the payment') }}</p>
        @else
            <ol class="text" style="padding-left:20px;margin-top:0">@if ($manual->instructions)@foreach (array_filter(array_map('trim', explode("\n", $manual->instructions))) as $line)<li>{{ $line }}</li>@endforeach @else<li>{{ __('Open') }} {{ $manual->name }}{{ $manual->action ? ' '.__('and choose').' ' : '' }}<b>{{ $manual->action }}</b>.</li>@endif<li>{{ __('Send') }} <b>{{ taka($amount, 2) }}</b> {{ __('to') }} <b>{{ $manual->number }}</b>@if ($manual->kind) ({{ $manual->kind }})@endif <button type="button" class="link" data-copy="{{ $manual->number }}">{{ __('Copy') }}</button></li><li>{{ __('Write') }} <b>{{ $order->number }}</b> {{ __('as the reference.') }}</li><li>{{ __('Put your number and the TrxID below.') }}</li></ol><br>
        @endif
            <label class="field"><span>{{ $isBank ? __('Your name or account number you paid from') : __('The :name number you paid from', ['name' => $manual->name]) }} <em>*</em></span><input name="sender" required maxlength="{{ $isBank ? 60 : 30 }}" value="{{ old('sender', $isBank ? $order->name : $order->phone) }}"></label>
            <label class="field"><span>{{ $isBank ? __('Transaction number (if the bank gave one)') : __('TrxID') }} @unless ($isBank)<em>*</em>@endunless</span><input name="transaction_id" @required(! $isBank) maxlength="60" value="{{ old('transaction_id') }}" @unless ($isBank) placeholder="{{ __('Like 9A7B6C5D4E') }}" @endunless style="text-transform:uppercase"></label>
            <div class="field"><p class="label">{{ __('Receipt') }} {{ $isBank ? '' : __('(optional)') }} @if ($isBank)<em>*</em>@endif</p><label class="drop"><input type="file" name="receipt" accept="application/pdf,image/jpeg,image/png,image/webp" @required($isBank)>{{ icon('cloud-upload', 34) }}<br>{{ __('Choose the PDF or a photo of the receipt') }}<small>{{ __('PDF, JPG, PNG or WebP, up to 8 MB. Only the shop can open it.') }}</small><span></span></label></div>
            <button class="btn big">{{ __('I have paid') }}</button></form>
    @else
        <form method="post" action="{{ App\Http\Controllers\CheckoutController::link('order.online', $order) }}">@csrf<button class="btn big">{{ icon('lock', 18) }}{{ __('Go to the payment page') }}</button></form>
        <p class="sign-end">{{ $order->payment_method === 'online' ? __('You can pay by card or mobile banking on SSLCommerz.') : __('You will go to the safe page of').' '.$order->paymentLabel().' '.__('and come back here after paying.') }}</p>
    @endif
    <p class="sign-end"><a href="{{ App\Http\Controllers\CheckoutController::link('order.confirmed', $order) }}">{{ __('Pay later and see my order') }}</a></p>
</div></div>
@endsection
