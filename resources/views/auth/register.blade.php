@extends('layouts.shop')
@section('title', __('Create New Account').' | '.setting('site_name'))
@section('private', '1')
@section('body', 'white')
@section('content')
<div class="wrap"><div @class(['sign bare', 'one' => ! setting('otp_enabled')])>
    <div class="sign-head side">{{ icon('user-plus', 28) }}<div><h1>{{ __('Create New Account') }}</h1><p>{{ __('Register to get started') }}</p></div></div>
    <div class="sign-two">
        @if (setting('otp_enabled'))<form class="sign-left" method="post" action="{{ route('otp.send') }}">@csrf
            <h2>{{ __('Signup With Mobile Number') }}</h2>
            <label class="field"><span>{{ __('Mobile Number') }}</span><i class="in">{{ icon('smartphone', 18) }}</i><input name="phone" inputmode="tel" autocomplete="tel-national" placeholder="01*********" required maxlength="17" value="{{ old('phone') }}"></label>
            <button class="btn">{{ __('Send OTP') }}</button>
        </form>
        <div class="or"><span>{{ __('OR') }}</span></div>@endif
        <form class="sign-right" method="post" action="{{ route('register') }}">@csrf
            <h2>{{ __('Register a new account') }}</h2>
            <label class="field"><span>{{ __('Your name') }} <em>*</em></span><i class="in">{{ icon('user', 18) }}</i><input name="name" placeholder="{{ __('Your name') }}" autocomplete="name" required minlength="2" maxlength="100" value="{{ old('name') }}"></label>
            <label class="field"><span>{{ __('Email') }} <em>*</em></span><i class="in">{{ icon('mail', 18) }}</i><input name="email" placeholder="{{ __('Email address') }}" type="email" autocomplete="email" required maxlength="150" value="{{ old('email') }}"></label>
            <div class="field"><label class="label" for="password">{{ __('Password') }} <em>*</em></label><i class="in">{{ icon('lock', 18) }}</i><input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" placeholder="{{ __('Password (8 letters or more)') }}">@include('partials.eye')</div>
            <label class="field"><span>{{ __('Address') }}</span><i class="in">{{ icon('map-pin', 18) }}</i><input name="address" placeholder="{{ __('Address') }}" autocomplete="street-address" maxlength="250" value="{{ old('address') }}"></label>
            <button class="btn">{{ __('Register account') }}</button>
        </form>
    </div>
    <p class="with">{{ __('or signup with') }}</p><a class="google" href="{{ route('google') }}">@include('partials.google'){{ __('Google') }}</a>
    <p class="sign-end">{{ __('Have an account?') }} <a href="{{ route('login') }}">{{ __('Sign in') }}</a></p>
</div></div>
@endsection
