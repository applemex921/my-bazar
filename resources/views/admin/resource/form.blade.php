@extends('layouts.admin')
@section('title', ($row->exists ? 'Edit ' : 'New ').strtolower($config['single']))
@section('actions')<a class="b soft" href="{{ route('admin.resource.index', $config['key']) }}">Back to list</a>@endsection
@section('content')
@isset($config['note'])<div class="note plain">{{ icon('info', 19) }}<div>{{ $config['note'] }}</div></div>@endisset
<form class="panel narrow" method="post" enctype="multipart/form-data" action="{{ $row->exists ? route('admin.resource.update', [$config['key'], $row->id]) : route('admin.resource.store', $config['key']) }}">@csrf @if ($row->exists)@method('put')@endif
@foreach ($config['fields'] as $field)
    @php($value = $row->{$field[0]})
    @include('admin.parts.field', ['name' => $field[0], 'label' => $field[1].(in_array('required', $field[3], true) ? ' *' : ''), 'type' => $field[2], 'value' => $value instanceof DateTimeInterface ? $value->format('Y-m-d') : $value, 'options' => isset($field[4]) ? $field[4]() : [], 'help' => ''])
@endforeach
<button class="b big">Save</button></form>
@endsection
