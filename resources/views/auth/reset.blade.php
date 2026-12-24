@extends('layouts.shop')
@section('title', __('New Password').' | '.setting('site_name'))
@section('private', '1')
@section('body', 'grey')
@section('content')
<div class="wrap"><div class="sign small"><div class="sign-head">{{ icon('key-round', 30) }}<h1>{{ __('Make a new password') }}</h1></div>
    <form method="post" action="{{ route('password.update') }}">@csrf<input type="hidden" name="token" value="{{ $token }}">
        <label class="field"><span>{{ __('Email') }}</span><input name="email" type="email" autocomplete="email" required value="{{ old('email', $email) }}"></label>
        <div class="field"><label class="label" for="password">{{ __('New password') }}</label><input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" placeholder="{{ __('8 letters or more') }}">@include('partials.eye')</div>
        <label class="field"><span>{{ __('New password again') }}</span><input name="password_confirmation" type="password" autocomplete="new-password" required minlength="8"></label>
        <button class="btn">{{ __('Save password') }}</button></form></div></div>
@endsection
