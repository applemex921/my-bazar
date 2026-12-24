@extends('layouts.shop')
@section('title', __('Sign In').' | '.setting('site_name'))
@section('private', '1')
@section('body', 'white')
@section('content')
<div class="wrap"><div @class(['sign bare', 'one' => ! setting('otp_enabled')])>
    <div class="sign-head side">{{ icon('key-round', 28) }}<div><h1>{{ __('Signin') }}</h1><p>{{ __('Access your account securely') }}</p></div></div>
    <div class="sign-two">
        @if (setting('otp_enabled'))<form class="sign-left" method="post" action="{{ route('otp.send') }}">@csrf
            <h2>{{ __('Login With Mobile Number') }}</h2>
            <label class="field"><span>{{ __('Mobile Number') }}</span><i class="in">{{ icon('smartphone', 18) }}</i><input name="phone" inputmode="tel" autocomplete="tel-national" placeholder="01*********" required maxlength="17" value="{{ old('phone') }}"></label>
            <button class="btn">{{ __('Send OTP') }}</button>
        </form>
        <div class="or"><span>{{ __('OR') }}</span></div>@endif
        <form class="sign-right" method="post" action="{{ route('login') }}">@csrf
            <h2>{{ setting('otp_enabled') ? __('Login With Credentials') : __('Login With Email') }}</h2>
            <label class="field"><span>{{ __('Email') }}</span><i class="in">{{ icon('mail', 18) }}</i><input name="login" type="email" placeholder="{{ __('Email address') }}" autocomplete="username" required maxlength="150" value="{{ old('login') }}"></label>
            <div class="field"><label class="label" for="password">{{ __('Password') }}</label><i class="in">{{ icon('lock', 18) }}</i><input id="password" name="password" type="password" autocomplete="current-password" placeholder="{{ __('Password') }}" required maxlength="200">@include('partials.eye')</div>
            <div class="sign-row"><label class="tick"><input type="checkbox" name="remember" value="1">{{ __('Remember me') }}</label><a href="{{ route('password.request') }}">{{ __('Forgotten password?') }}</a></div>
            <button class="btn">{{ __('Login') }}</button>
        </form>
    </div>
    <p class="with">{{ __('or signin with') }}</p><a class="google" href="{{ route('google') }}">@include('partials.google'){{ __('Google') }}</a>
    <p class="sign-end">{{ __('New here?') }} <a href="{{ route('register') }}">{{ __('Create an account') }}</a></p>
</div></div>
@endsection
