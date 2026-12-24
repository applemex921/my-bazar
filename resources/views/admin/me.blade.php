@extends('layouts.admin')
@section('title', 'My account')
@section('sub', 'You are logged in as '.strtolower(auth()->user()->roleLabel()))
@section('content')
@php($me = auth()->user())
<form class="panel narrow" method="post" action="{{ route('admin.me.save') }}">@csrf @method('put')
<div class="two-in"><label class="f"><span>Name</span><input name="name" required maxlength="100" value="{{ old('name', $me->name) }}"></label><label class="f"><span>Email (for login)</span><input name="email" type="email" required maxlength="150" value="{{ old('email', $me->email) }}"></label>
<label class="f"><span>New password (empty = no change)</span><input name="password" type="password" minlength="8" autocomplete="new-password"></label><label class="f"><span>New password again</span><input name="password_confirmation" type="password" minlength="8" autocomplete="new-password"></label></div>
<label class="f"><span>Password now *</span><input name="current_password" type="password" required autocomplete="current-password"></label><button class="b">Save</button></form>
@endsection
