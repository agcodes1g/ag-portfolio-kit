@extends('layouts.admin')
@section('title', 'My profile')
@section('content')
<div class="agui-page-header"><div><h1>My profile</h1><p class="agui-breadcrumb">Your sign-in details. Every change asks for your current password.</p></div></div>
@if ($errors->any())<div class="agui-alert agui-alert-danger">{{ $errors->first() }}</div>@endif

@if (session('recovery_codes'))
<div class="agui-card agui-mb-lg" style="border-color:var(--ash-ok)"><div class="agui-card-body">
    <h3 style="margin-top:0">Your recovery codes</h3>
    <p class="agui-form-hint"><strong>Save these now, they are shown only once.</strong> Each code works one time if you lose your phone.</p>
    <pre style="font-size:1.05rem;line-height:1.8;margin:0;columns:2;">@foreach (session('recovery_codes') as $c){{ $c }}
@endforeach</pre>
</div></div>
@endif

<div class="agui-card agui-mb-lg"><div class="agui-card-body">
    <h3 style="margin-top:0">Name and email</h3>
    <form method="POST" action="{{ route('admin.profile.update') }}" style="max-width:420px">
        @csrf @method('PUT')
        <div class="agui-form-group"><label class="agui-form-label">Name</label><input class="agui-form-control" name="name" value="{{ old('name', $user->name) }}" required maxlength="120"></div>
        <div class="agui-form-group"><label class="agui-form-label">Email (used to sign in)</label><input class="agui-form-control" type="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="username"></div>
        <div class="agui-form-group"><label class="agui-form-label">Current password</label><input class="agui-form-control" type="password" name="current_password" required autocomplete="current-password"></div>
        <button class="agui-btn agui-btn-primary" type="submit">Save profile</button>
    </form>
</div></div>

<div class="agui-card agui-mb-lg"><div class="agui-card-body">
    <h3 style="margin-top:0">Message notifications <span class="agui-badge {{ $user->notify_messages ? 'is-live' : '' }}" style="font-size:.75rem;vertical-align:middle;">{{ $user->notify_messages ? 'ON' : 'OFF' }}</span></h3>
    <form method="POST" action="{{ route('admin.profile.notifications') }}">
        @csrf
        <label style="display:flex;gap:.6rem;align-items:center;font-weight:600;"><input type="checkbox" name="notify_messages" value="1" @checked($user->notify_messages)> Email me new contact messages</label>
        <p class="agui-form-hint">Sent to {{ $user->email }}. Messages are also always listed under Messages.@if (! \App\Support\MessageSettings::emailEnabled()) <strong>The master email switch is currently off</strong> (<a href="{{ route('admin.msgsettings') }}">Message settings</a>).@endif</p>
        <button class="agui-btn agui-btn-primary" type="submit">Save</button>
    </form>
</div></div>

<div class="agui-card agui-mb-lg"><div class="agui-card-body">
    <h3 style="margin-top:0">Change password</h3>
    <form method="POST" action="{{ route('admin.profile.password') }}" style="max-width:420px">
        @csrf @method('PUT')
        <div class="agui-form-group"><label class="agui-form-label">Current password</label><input class="agui-form-control" type="password" name="current_password" required autocomplete="current-password"></div>
        <div class="agui-form-group"><label class="agui-form-label">New password</label><input class="agui-form-control" type="password" name="password" required autocomplete="new-password">
            <p class="agui-form-hint">At least 12 characters with upper and lower case letters and a number. Known breached passwords are rejected.</p></div>
        <div class="agui-form-group"><label class="agui-form-label">Repeat new password</label><input class="agui-form-control" type="password" name="password_confirmation" required autocomplete="new-password"></div>
        <button class="agui-btn agui-btn-primary" type="submit">Change password</button>
    </form>
</div></div>

<div class="agui-card"><div class="agui-card-body">
    <h3 style="margin-top:0">Two-step sign-in <span class="agui-badge" style="font-size:.75rem;vertical-align:middle;">{{ $user->hasTwoFactor() ? 'ON' : ($setupSecret ? 'SETTING UP' : 'OFF') }}</span></h3>

    @if ($user->hasTwoFactor())
        <p class="agui-form-hint">Signing in needs your password and a 6-digit code from your authenticator app. Recovery codes left: <strong>{{ $recoveryLeft }}</strong>.</p>
        <div style="display:flex;gap:1.5rem;flex-wrap:wrap;align-items:flex-start;">
            <form method="POST" action="{{ route('admin.profile.2fa.recovery') }}" style="max-width:300px">
                @csrf
                <div class="agui-form-group"><label class="agui-form-label">Password</label><input class="agui-form-control" type="password" name="current_password" required autocomplete="current-password"></div>
                <button class="agui-btn" type="submit">Make new recovery codes</button>
            </form>
            <form method="POST" action="{{ route('admin.profile.2fa.disable') }}" style="max-width:300px" data-confirm="Turn two-step sign-in OFF?">
                @csrf @method('DELETE')
                <div class="agui-form-group"><label class="agui-form-label">Password</label><input class="agui-form-control" type="password" name="current_password" required autocomplete="current-password"></div>
                <button class="agui-btn agui-btn-danger" type="submit">Turn off</button>
            </form>
        </div>

    @elseif ($setupSecret)
        <ol style="padding-left:1.2rem">
            <li>In your authenticator app (Google Authenticator, Microsoft Authenticator, Authy, 1Password, Bitwarden...) choose <em>Add account</em> then <em>Enter a setup key</em>.</li>
            <li>Account: <strong>{{ $user->email }}</strong>. Key (time-based):
                <div style="font-family:ui-monospace,Consolas,monospace;font-size:1.15rem;letter-spacing:.08em;margin:.4rem 0;padding:.6rem .8rem;background:var(--ash-bg);border:1px dashed var(--ash-line);border-radius:10px;word-break:break-all;user-select:all;">{{ trim(chunk_split($setupSecret, 4, ' ')) }}</div>
                <a href="{{ $setupUri }}" style="font-size:.85rem;">On the same phone? Tap to open the app.</a></li>
            <li>Type the 6-digit code the app shows:</li>
        </ol>
        <form method="POST" action="{{ route('admin.profile.2fa.confirm') }}" style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:flex-end;">
            @csrf
            <div class="agui-form-group" style="margin:0"><label class="agui-form-label">Code</label><input class="agui-form-control" name="code" required inputmode="numeric" autocomplete="one-time-code" maxlength="7" style="width:140px"></div>
            <button class="agui-btn agui-btn-primary" type="submit">Turn on</button>
        </form>
        <form method="POST" action="{{ route('admin.profile.2fa.cancel') }}" style="margin-top:.6rem">@csrf<button class="agui-btn" type="submit">Cancel setup</button></form>

    @else
        <p class="agui-form-hint">Adds a one-time code from your phone to every sign-in, so a stolen password is not enough. Recommended.</p>
        <form method="POST" action="{{ route('admin.profile.2fa.start') }}" style="max-width:300px">
            @csrf
            <div class="agui-form-group"><label class="agui-form-label">Password</label><input class="agui-form-control" type="password" name="current_password" required autocomplete="current-password"></div>
            <button class="agui-btn agui-btn-primary" type="submit">Set up two-step sign-in</button>
        </form>
    @endif
</div></div>
@endsection
