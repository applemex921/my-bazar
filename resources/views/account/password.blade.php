@extends('layouts.account', ['heading' => __('Change Password')])
@section('main')
<div class="acc-head"><h1>{{ __('Change Password') }}</h1></div>
<form class="box" style="max-width:520px" method="post" action="{{ route('account.password') }}">@csrf
@if (auth()->user()->has_password)<label class="field"><span>{{ __('Current password') }}</span><input name="current_password" type="password" required autocomplete="current-password"></label>@endif
<label class="field"><span>{{ __('New password') }}</span><input name="password" type="password" required minlength="8" autocomplete="new-password"></label><label class="field"><span>{{ __('New password again') }}</span><input name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"></label><button class="btn">{{ __('Update password') }}</button></form>
@endsection
