@extends('layouts.admin')
@section('title', $tab === 'gateways' ? 'Payment gateways' : 'Settings')
@section('sub', $tab === 'gateways' ? 'Companies that take card and mobile payments for you' : 'Everything about the shop that is not a product or a page')
@section('content')
<nav class="tabs wrap">@foreach ($tabs as $key => [$label, $image])<a href="{{ route('admin.settings', $key) }}" @class(['on' => $tab === $key])>{{ icon($image, 16) }}{{ $label }}</a>@endforeach</nav>
@includeIf("admin.settings.{$tab}-top")
@php
    $folded = in_array($tab, ['gateways', 'mail'], true);
    $names = fn ($group) => array_column($group['fields'], 0);
    $open = fn ($group) => $errors->hasAny($names($group)) || match ($tab) {
        'gateways' => false,
        'mail' => $group['key'] === '' || in_array($group['key'], $ways, true) || (! $ways && $group['key'] === 'google'),
        default => true,
    };
    $state = fn ($group) => match (true) {
        $tab === 'gateways' => $ready[$group['key']] ? ['delivered', 'On'] : ['', 'Off'],
        $tab === 'mail' && $group['key'] !== '' => in_array($group['key'], $ways, true) ? ['delivered', 'Ready'] : ['', 'Not set up'],
        default => null,
    };
@endphp
<div class="cols setting-cols"><form class="panel narrow" id="settings" method="post" enctype="multipart/form-data" action="{{ route('admin.settings.update', $tab) }}">@csrf
@foreach ($groups as $group)
    @if ($folded)
        <details class="fold" id="part-{{ $group['key'] ?: 'main' }}" @if ($open($group)) open @endif><summary><b>{{ $group['title'] }}</b>@if ($pill = $state($group))<em class="pill {{ $pill[0] }}">{{ $pill[1] }}</em>@endif{{ icon('chevron-down', 17) }}</summary>
            <div @class(['pairs' => $tab === 'gateways'])>@if ($group['help'])<p class="muted part-help">{{ $group['help'] }}</p>@endif @foreach ($group['fields'] as $field)@include('admin.parts.setting')@endforeach</div></details>
    @elseif ($group['key'] === 'advanced')
        <details class="fold" @if ($errors->hasAny($names($group)) || ($customSms ?? false)) open @endif><summary><b>{{ $group['title'] }}</b>{{ icon('chevron-down', 17) }}</summary><div><p class="muted part-help">{{ $group['help'] }}</p>@foreach ($group['fields'] as $field)@include('admin.parts.setting')@endforeach</div></details>
    @else
        @if ($group['title'])<h3 class="part-title">{{ $group['title'] }}</h3>@if ($group['help'])<p class="muted part-help">{{ $group['help'] }}</p>@endif @endif
        @foreach ($group['fields'] as $field)
            @if ($field[0] === 'sms_url')<div class="company" data-sms="{{ json_encode(App\Support\SmsCompanies::names()) }}" data-now="{{ $company->name ?? '' }}">{{ icon('message-circle', 20) }}<div><small>SMS company</small><b>{{ $company->name ?? 'Paste the API address below' }}</b></div></div>@endif
            @include('admin.parts.setting')
        @endforeach
    @endif
@endforeach
@if ($tab === 'login')<div class="note plain">{{ icon('info', 18) }}<div>Google asks for a return address. Use this one: <b>{{ route('google.callback') }}</b></div></div>@endif
<button class="b big save-bar">Save settings</button></form>
<div>@includeIf("admin.settings.{$tab}-side")</div></div>
@endsection
