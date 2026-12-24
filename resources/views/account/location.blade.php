@extends('layouts.shop')
@section('title', __('Your Location').' | '.setting('site_name'))
@section('private', '1')
@section('body', 'grey')
@section('content')
@php($me = auth()->user())
<div class="wrap"><div class="sign place">
    <div class="sign-head">{{ icon('map-pin', 30) }}<h1>{{ __('Where should we bring your orders?') }}</h1><p>{{ __('Share your location so our delivery person finds you easily. This is your choice, you can skip it.') }}</p></div>
    <form method="post" action="{{ route('location') }}">@csrf
        @include('partials.locate', ['place' => $me->lat !== null ? $me : null, 'first' => true])
        <button class="btn big" data-needs-place @disabled($me->lat === null)>{{ __('Save and continue') }}</button>
    </form>
    <form method="post" action="{{ route('location.skip') }}" class="sign-end">@csrf<button class="link">{{ __('Skip for now') }}</button></form>
    <p class="locate-why">{{ icon('shield-check', 17) }}{{ __('Only the shop sees it, together with your orders. You can remove it any time in your account, under Address.') }}</p>
</div></div>
@endsection
