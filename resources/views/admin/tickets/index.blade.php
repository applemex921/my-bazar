@extends('layouts.admin')
@section('title', 'Messages')
@section('sub', 'Messages from the chat box, support tickets and agent applications')
@section('content')
<nav class="tabs">@foreach (['' => 'All', 'message' => 'Website messages', 'support' => 'Support tickets', 'agent' => 'Agent applications'] as $key => $label)<a href="{{ route('admin.tickets', array_filter(['type' => $key])) }}" @class(['on' => (string) $type === $key])>{{ $label }}</a>@endforeach</nav>
<section class="panel flush"><div class="scroll"><table><thead><tr><th>From</th><th>Subject</th><th>Status</th><th>Last change</th><th></th></tr></thead><tbody>@forelse ($tickets as $ticket)<tr><td><b>{{ $ticket->name }}</b><small>{{ $ticket->phone }}</small></td><td>{{ $ticket->subject }}</td><td><span class="pill {{ ['open' => 'pending', 'answered' => 'confirmed'][$ticket->status] ?? '' }}">{{ ucfirst($ticket->status) }}</span></td><td>{{ $ticket->updated_at->diffForHumans() }}</td><td><a class="b small soft" href="{{ route('admin.tickets.show', $ticket) }}">Open</a></td></tr>@empty<tr><td colspan="5" class="none">No messages</td></tr>@endforelse</tbody></table></div>{{ $tickets->links('admin.parts.pager') }}</section>
@endsection
