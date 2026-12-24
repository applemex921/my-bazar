@extends('layouts.shop')
@section('title', __('Enter Code').' | '.setting('site_name'))
@section('private', '1')
@section('body', 'grey')
@section('content')
<div class="wrap"><div class="sign small">
    <div class="sign-head">{{ icon('smartphone', 30) }}<h1>{{ __('Enter the code') }}</h1><p>{{ __('We sent 6 digits to') }} {{ $phone }}</p></div>
    @if (session('ok'))<p class="hint">{{ session('ok') }}</p><br>@endif
    <form method="post" action="{{ route('otp') }}">@csrf<label class="field"><span>{{ __('Code') }}</span><input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus style="text-align:center;font-size:22px;letter-spacing:9px"></label><button class="btn">{{ __('Verify and continue') }}</button></form>
    <form method="post" action="{{ route('otp.send') }}" class="sign-end">@csrf<input type="hidden" name="phone" value="{{ $phone }}">{{ __('No code?') }} <button class="link">{{ __('Send again') }}</button> {{ __('or') }} <a href="{{ route('login') }}">{{ __('change number') }}</a></form>
</div></div>
@endsection
