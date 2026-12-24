@extends('layouts.admin')
@section('title', $ticket->subject)
@section('sub', 'From '.$ticket->name.', '.$ticket->phone)
@section('actions')<a class="b soft" href="{{ route('admin.tickets') }}">Back to list</a>@endsection
@section('content')
<section class="panel narrow"><div class="talk">@foreach ($ticket->messages as $message)<p @class(['mine' => $message->from_admin])>{{ $message->body }}<small>{{ $message->from_admin ? ($message->user?->name ?? 'Shop') : $ticket->name }}, {{ $message->created_at->format('d M Y, h:i A') }}</small></p>@endforeach</div>
@if ($ticket->user_id && auth()->user()->can('customers.view'))<p class="muted">Customer account: <a class="blue" href="{{ route('admin.customers.show', $ticket->user_id) }}">{{ $ticket->name }}</a></p>@endif
@unless ($ticket->user_id)<div class="note plain">{{ icon('info', 18) }}<div>This person has no account, so please call or message {{ $ticket->phone }}. A reply here is only kept as your note.</div></div>@endunless
<form method="post" action="{{ route('admin.tickets.reply', $ticket) }}">@csrf<label class="f"><span>Reply</span><textarea name="body" rows="4" maxlength="3000"></textarea>@if ($ticket->user_id)<small>The customer sees it in the account, and gets it by email when email is set up.</small>@endif</label><div class="row"><button class="b">Send</button><button class="b soft" name="close" value="1">Close this</button></div></form></section>
@endsection
