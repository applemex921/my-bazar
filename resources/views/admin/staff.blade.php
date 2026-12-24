@extends('layouts.admin')
@section('title', 'Staff & permissions')
@section('sub', 'Add managers and sellers, give them a login, and choose what each role may do')
@section('content')
@php
    $me = auth()->user();
    $roles = ['manager' => 'Manager', 'seller' => 'Seller', 'admin' => 'Main admin'];
@endphp
<div class="cols wide-left">
<div>
@foreach ($roles as $role => $label)
    <section class="panel"><header><h2>{{ Str::plural($label) }} <span class="muted">({{ count($staff[$role] ?? []) }})</span></h2>@if ($role !== 'admin')<span class="muted">Login page: <a class="blue" href="{{ route($role) }}">{{ route($role) }}</a></span>@endif</header>
    @forelse ($staff[$role] ?? [] as $person)
        <div class="mini person"><span class="face">{{ mb_strtoupper(mb_substr($person->name, 0, 1)) }}</span><div>{{ $person->name }}<small>{{ $person->email }}</small></div>
        @if ($person->is($me))<span class="pill delivered">You</span><a class="b small soft" href="{{ route('admin.me') }}">Change</a>
        @else
            @if ($person->is_blocked)<span class="pill cancelled">Login off</span>@endif
            <form method="post" action="{{ route('admin.staff.block', $person) }}">@csrf<button class="b small soft">{{ $person->is_blocked ? 'Turn login on' : 'Turn login off' }}</button></form>
            <form method="post" action="{{ route('admin.staff.remove', $person) }}" data-confirm="Remove {{ $person->name }}? This person cannot log in any more.">@csrf @method('delete')<button class="b small danger">Remove</button></form>
        @endif</div>
        @unless ($person->is($me))<details class="edit-person"><summary>Change name, email, password or role</summary><form method="post" action="{{ route('admin.staff.update', $person) }}">@csrf @method('put')<div class="two-in"><label class="f"><span>Name</span><input name="name" required maxlength="100" value="{{ $person->name }}"></label><label class="f"><span>Email (for login)</span><input name="email" type="email" required maxlength="150" value="{{ $person->email }}"></label><label class="f"><span>New password (empty = no change)</span><input name="password" type="password" minlength="8" autocomplete="new-password"></label><label class="f"><span>Role</span><select name="role">@foreach ($roles as $key => $text)<option value="{{ $key }}" @selected($key === $role)>{{ $text }}</option>@endforeach</select></label></div><button class="b small">Save</button></form></details>@endunless
    @empty<p class="none">No {{ strtolower($label) }} yet. Add one in the form.</p>@endforelse</section>
@endforeach
</div>
<section class="panel"><header><h2>Add a person</h2></header><form method="post" action="{{ route('admin.staff.add') }}">@csrf
    <label class="f"><span>Role</span><select name="role">@foreach ($roles as $key => $text)<option value="{{ $key }}" @selected(old('role') === $key)>{{ $text }}</option>@endforeach</select><small>A main admin can change everything, also the settings and other staff.</small></label>
    <label class="f"><span>Name</span><input name="name" required maxlength="100" value="{{ old('name') }}"></label><label class="f"><span>Email (for login)</span><input name="email" type="email" required maxlength="150" value="{{ old('email') }}"></label><label class="f"><span>Password</span><input name="password" type="password" minlength="8" required autocomplete="new-password"><small>8 letters or more. Give the email and password to the person yourself.</small></label><button class="b big">Add</button></form></section>
</div>
<form class="panel flush" id="permissions" method="post" action="{{ route('admin.staff.permissions') }}">@csrf
<header><h2>What each role may do</h2><span class="muted">Settings, payment keys and staff accounts always stay with the main admin</span></header>
<div class="scroll"><table class="allow"><thead><tr><th>Permission</th>@foreach (App\Support\Permissions::ROLES as $role => $label)<th>{{ $label }}</th>@endforeach</tr></thead>
@foreach ($groups as $group => $rows)<tbody><tr class="group"><th colspan="3">{{ $group }}</th></tr>@foreach ($rows as $key => [$text])<tr><td>{{ $text }}</td>@foreach (App\Support\Permissions::ROLES as $role => $label)<td><label class="switch"><input type="checkbox" name="allow[{{ $role }}][]" value="{{ $key }}" @checked(in_array($key, $allowed[$role], true)) aria-label="{{ $label }}: {{ $text }}"><i></i></label></td>@endforeach</tr>@endforeach</tbody>@endforeach
</table></div><div class="save-row"><button class="b">Save permissions</button></div></form>
@endsection
