@extends('layouts.admin')
@section('title', 'Admin users')
@section('content')
<div class="agui-page-header"><div><h1>Admin users</h1><p class="agui-breadcrumb">Up to {{ $max }} admin accounts ({{ $users->count() }} in use). Every change asks for <em>your</em> current password.</p></div></div>
@if ($errors->any())<div class="agui-alert agui-alert-danger">{{ $errors->first() }}</div>@endif

@foreach ($users as $u)
@php $mine = $u->id === auth()->id(); $readOnly = $mine || $u->isRoot(); @endphp
<div class="agui-card agui-mb-lg"><div class="agui-card-body">
    <h3 style="margin-top:0">{{ $u->name }}
        @if ($mine)<span class="agui-badge" style="font-size:.75rem">you</span>@endif
        @if ($u->isRoot())<span class="agui-badge" style="font-size:.75rem">root</span>@endif
        <span class="agui-badge" style="font-size:.75rem">2-step {{ $u->hasTwoFactor() ? 'on' : 'off' }}</span>
        <span class="agui-badge {{ $u->notify_messages ? 'is-live' : '' }}" style="font-size:.75rem">message emails {{ $u->notify_messages ? 'on' : 'off' }}</span></h3>
    @if ($readOnly)
        <dl class="facts"><dt>Name</dt><dd>{{ $u->name }}</dd><dt>Email</dt><dd>{{ $u->email }}</dd></dl>
        <p class="agui-form-hint" style="margin-bottom:0">
            @if ($mine)This is your account: change it in <a href="{{ route('admin.profile') }}">My profile</a>.
            @else The root admin is protected: only that admin can change it, and it cannot be removed.@endif
        </p>
    @else
        <form method="POST" action="{{ route('admin.users.update', $u) }}" style="display:grid;gap:.6rem;max-width:460px">
            @csrf @method('PUT')
            <input class="agui-form-control" name="name" value="{{ $u->name }}" required maxlength="120" placeholder="Name">
            <input class="agui-form-control" type="email" name="email" value="{{ $u->email }}" required placeholder="Email">
            <input class="agui-form-control" type="password" name="password" placeholder="New password (leave blank to keep)" autocomplete="new-password">
            <label style="display:flex;gap:.5rem;align-items:center;"><input type="checkbox" name="notify_messages" value="1" @checked($u->notify_messages)> Email them new contact messages</label>
            <input class="agui-form-control" type="password" name="current_password" required placeholder="Your current password" autocomplete="current-password">
            <div><button class="agui-btn agui-btn-primary" type="submit">Save</button></div>
        </form>
        <details style="margin-top:1rem"><summary style="cursor:pointer">More actions</summary>
            <div style="display:flex;gap:1.5rem;flex-wrap:wrap;margin-top:.8rem">
                @if ($u->hasTwoFactor())
                <form method="POST" action="{{ route('admin.users.2fa.reset', $u) }}" style="display:grid;gap:.5rem;max-width:300px" data-confirm="Clear two-step sign-in for {{ $u->email }}?">
                    @csrf
                    <input class="agui-form-control" type="password" name="current_password" required placeholder="Your current password">
                    <button class="agui-btn" type="submit">Clear their two-step sign-in</button>
                </form>
                @endif
                <form method="POST" action="{{ route('admin.users.destroy', $u) }}" style="display:grid;gap:.5rem;max-width:300px">
                    @csrf @method('DELETE')
                    <input class="agui-form-control" name="confirm" required placeholder="Type DELETE" autocomplete="off">
                    <input class="agui-form-control" type="password" name="current_password" required placeholder="Your current password">
                    <button class="agui-btn agui-btn-danger" type="submit">Remove this admin</button>
                </form>
            </div>
        </details>
    @endif
</div></div>
@endforeach

@if ($users->count() < $max)
<div class="agui-card"><div class="agui-card-body">
    <h3 style="margin-top:0">Add an admin</h3>
    <form method="POST" action="{{ route('admin.users.store') }}" style="display:grid;gap:.6rem;max-width:460px">
        @csrf
        <input class="agui-form-control" name="name" required maxlength="120" placeholder="Name">
        <input class="agui-form-control" type="email" name="email" required placeholder="Email">
        <input class="agui-form-control" type="password" name="password" required placeholder="Password (12+ characters, mixed case, a number)" autocomplete="new-password">
        <label style="display:flex;gap:.5rem;align-items:center;"><input type="checkbox" name="notify_messages" value="1"> Email them new contact messages</label>
        <input class="agui-form-control" type="password" name="current_password" required placeholder="Your current password" autocomplete="current-password">
        <div><button class="agui-btn agui-btn-primary" type="submit">Add admin</button></div>
    </form>
</div></div>
@else
<div class="agui-alert">The limit of {{ $max }} admin accounts is reached. Remove one to add another.</div>
@endif
@endsection
