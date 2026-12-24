@extends('layouts.shop')
@section('title', __('Forgotten Password').' | '.setting('site_name'))
@section('private', '1')
@section('body', 'grey')
@section('content')
@php($byPhone = app(App\Services\PasswordHelp::class)->canText())
<div class="wrap"><div class="sign small"><div class="sign-head">{{ icon('key-round', 30) }}<h1>{{ __('Forgotten password?') }}</h1><p>{{ __('We will send you a code and a link to make a new one') }}</p></div>
    @if (session('reset_link'))<div class="mail-sent">{{ icon('mail', 26) }}<p>{{ session('ok') }}</p><a class="btn" href="{{ session('reset_link') }}">{{ __('Set a new password') }}</a></div>@endif
    <form method="post" action="{{ route('password.email') }}">@csrf<label class="field"><span>{{ $byPhone ? __('Email or mobile number') : __('Email') }}</span><input name="email" type="{{ $byPhone ? 'text' : 'email' }}" autocomplete="username" required maxlength="150" value="{{ old('email') }}"></label><button class="btn">{{ __('Send code') }}</button></form>
    <p class="sign-end"><a href="{{ route('login') }}">{{ __('Back to sign in') }}</a> {{ __('or') }} <a href="{{ route('register') }}">{{ __('create an account') }}</a></p></div></div>
@endsection
