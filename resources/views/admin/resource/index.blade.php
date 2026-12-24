@extends('layouts.admin')
@section('title', $config['title'])
@section('sub', $rows->total().' in total')
@section('actions')<a class="b" href="{{ route('admin.resource.create', $config['key']) }}">{{ icon('plus', 16) }}Add {{ strtolower($config['single']) }}</a>@endsection
@section('content')
@isset($config['note'])<div class="note plain">{{ icon('info', 19) }}<div>{{ $config['note'] }}</div></div>@endisset
<form class="filters panel" method="get"><input name="q" type="search" value="{{ $search }}" placeholder="Search" aria-label="Search"><button class="b">Search</button></form>
<section class="panel flush"><div class="scroll"><table><thead><tr>@foreach ($config['columns'] as $label)<th>{{ $label }}</th>@endforeach<th></th></tr></thead><tbody>
@forelse ($rows as $row)<tr>@foreach ($config['columns'] as $key => $label)@php($value = data_get($row, $key))<td>
@if (in_array($key, ['image', 'logo', 'avatar'], true))@if ($value)<img class="cell" src="{{ image_url($value) }}" alt="" height="44" loading="lazy">@endif
@elseif (is_bool($value))@include('admin.parts.yes', ['yes' => $value])
@elseif ($value instanceof DateTimeInterface){{ $value->format('d M Y') }}
@elseif (in_array($key, ['name', 'title', 'label', 'bank_name', 'question', 'from_path'], true))<a class="strong" href="{{ route('admin.resource.edit', [$config['key'], $row->id]) }}">{{ $value }}</a>
@elseif ($key === 'number' && $row instanceof App\Models\BankAccount){{ $row->shownNumber() }}
@elseif ($key === 'kind' && $row instanceof App\Models\BankAccount){{ App\Models\BankAccount::KINDS[$value] ?? $value }}
@else{{ App\Support\AdminResources::POSITIONS[$value] ?? App\Support\AdminResources::LOCATIONS[$value] ?? ($key === 'type' ? App\Support\AdminResources::SECTIONS[$value] ?? ucfirst($value) : $value) }}@endif</td>@endforeach
<td class="row-actions"><a class="b small soft" href="{{ route('admin.resource.edit', [$config['key'], $row->id]) }}">Edit</a><form method="post" action="{{ route('admin.resource.destroy', [$config['key'], $row->id]) }}" data-confirm="Delete this for good?">@csrf @method('delete')<button class="b small danger" aria-label="Delete">{{ icon('trash-2', 14) }}</button></form></td></tr>
@empty<tr><td colspan="{{ count($config['columns']) + 1 }}" class="none">Nothing here yet</td></tr>@endforelse</tbody></table></div>{{ $rows->links('admin.parts.pager') }}</section>
@endsection
