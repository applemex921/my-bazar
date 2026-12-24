@extends('layouts.shop')
@section('title', __('New Password').' | '.setting('site_name'))
@section('private', '1')
@section('body', 'grey')
@section('content')
<div class="wrap"><div class="sign small">
    <div class="sign-head">{{ icon('mail', 30) }}<h1>{{ __('Check your') }} {{ str_contains($sentTo, '@') ? 'email' : 'phone' }}</h1><p>{{ __('If') }} <b>{{ $sentTo }}</b> {{ __('has an account, a 6-digit code is there now. Write it here with your new password.') }}</p></div>
    <form method="post" action="{{ route('password.code') }}">@csrf
        <label class="field"><span>{{ __('6-digit code') }}</span><input name="code" class="code-box" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus value="{{ old('code') }}"></label>
        <div class="field"><label class="label" for="password">{{ __('New password') }}</label><input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" placeholder="{{ __('8 letters or more') }}">@include('partials.eye')</div>
        <label class="field"><span>{{ __('New password again') }}</span><input name="password_confirmation" type="password" autocomplete="new-password" required minlength="8"></label>
        <button class="btn">{{ __('Save new password') }}</button></form>
    @if (str_contains($sentTo, '@'))<p class="hint">{{ __('On your phone you can also press the button inside the email. Please look in the Spam folder too.') }}</p>@endif
    <form method="post" action="{{ route('password.email') }}" class="sign-end">@csrf<input type="hidden" name="email" value="{{ $sentTo }}">{{ __('Nothing came?') }} <button class="link">{{ __('Send again') }}</button> {{ __('or') }} <a href="{{ route('password.request') }}">{{ __('change it') }}</a></form>
</div></div>
@endsection
