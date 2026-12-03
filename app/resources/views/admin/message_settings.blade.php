@extends('layouts.admin')
@section('title', 'Message settings')
@section('content')
<div class="agui-page-header">
    <div><h1>Message settings</h1><p class="agui-breadcrumb">Email notifications, sending limits and blocked senders.</p></div>
    <div><a class="agui-btn agui-btn-outline" href="{{ route('admin.messages.index') }}">&larr; Messages</a></div>
</div>
@if ($errors->any())<div class="agui-alert agui-alert-danger">{{ $errors->first() }}</div>@endif

<div class="agui-card agui-mb-lg"><div class="agui-card-body">
    <h3 style="margin-top:0">Guest message form <span class="agui-badge {{ $formOpen ? 'is-live' : '' }}" style="font-size:.75rem;vertical-align:middle;">{{ $formOpen ? 'ON' : 'OFF' }}</span></h3>
    <p class="agui-form-hint">Turn it off in <a href="{{ route('admin.home_content.index') }}">Home Page Content &rarr; Contact</a> (the "Show the message form" switch, or the whole Contact section). When off, the form is not shown and sending is refused.</p>
</div></div>

<div class="agui-card agui-mb-lg"><div class="agui-card-body">
    <h3 style="margin-top:0">Email notifications and limits</h3>
    <form method="POST" action="{{ route('admin.msgsettings.save') }}">
        @csrf
        <div class="agui-form-group">
            <label style="display:flex;gap:.6rem;align-items:center;font-weight:600;"><input type="checkbox" name="email_enabled" value="1" @checked($emailEnabled)> Email new messages to admins (master switch)</label>
            <p class="agui-form-hint">Each admin also chooses for themselves: <a href="{{ route('admin.profile') }}">My profile</a> for you, <a href="{{ route('admin.users.index') }}">Admin users</a> for others. Messages are always saved in the app, even if email fails.</p>
        </div>
        <div class="agui-form-group" style="max-width:260px">
            <label class="agui-form-label">Messages allowed per IP address, per day</label>
            <input class="agui-form-control" type="number" name="daily_limit" min="{{ \App\Support\MessageSettings::LIMIT_MIN }}" max="{{ \App\Support\MessageSettings::LIMIT_MAX }}" value="{{ old('daily_limit', $dailyLimit) }}" required>
            <p class="agui-form-hint">{{ \App\Support\MessageSettings::LIMIT_MIN }} to {{ \App\Support\MessageSettings::LIMIT_MAX }}. Default {{ \App\Support\MessageSettings::LIMIT_DEFAULT }}.</p>
        </div>
        <button class="agui-btn agui-btn-primary" type="submit">Save</button>
    </form>
    <p class="agui-form-hint" style="margin-top:1rem"><strong>Receiving now:</strong> {{ $emailEnabled ? (count($recipients) ? implode(', ', $recipients) : 'nobody (no admin has switched it on)') : 'nobody (master switch is off)' }}</p>
    @if ($mailer === 'log')<div class="agui-alert">MAIL_MAILER is "log": emails are only written to the log file. Set the SMTP MAIL_* values in .env to deliver them.</div>@endif
    <form method="POST" action="{{ route('admin.msgsettings.test') }}">@csrf<button class="agui-btn agui-btn-sm agui-btn-outline" type="submit">Send a test email to me</button></form>
</div></div>

<div class="agui-card agui-mb-lg"><div class="agui-card-body">
    <h3 style="margin-top:0">Blocked senders</h3>
    <p class="agui-form-hint">The contact form refuses these. <code>name@site.com</code> = one address &middot; <code>@site.com</code> = everyone at that domain &middot; <code>noreply@</code> = that mailbox at any domain &middot; <code>*</code> = wildcard.</p>

    <div class="two-col">
        <form method="POST" action="{{ route('admin.msgsettings.blocked.add') }}">
            @csrf
            <div class="agui-form-group"><label class="agui-form-label">Add (one per line, or comma separated)</label>
                <textarea class="agui-form-control" name="patterns" rows="4" required placeholder="spammer@example.net&#10;@spam-domain.com">{{ old('patterns') }}</textarea></div>
            <div class="agui-form-group"><input class="agui-form-control" name="note" maxlength="190" placeholder="Note (optional)"></div>
            <button class="agui-btn agui-btn-primary" type="submit">Add to list</button>
        </form>
        <form method="POST" action="{{ route('admin.msgsettings.blocked.import') }}" enctype="multipart/form-data" id="importForm">
            @csrf
            <div class="agui-form-group"><label class="agui-form-label">Upload a CSV (columns: pattern, note)</label>
                <input class="agui-form-control" type="file" name="csv" accept=".csv,text/csv,.txt" required>
                <p class="agui-form-hint"><a href="{{ route('admin.msgsettings.blocked.template') }}">Download the CSV template</a> &middot; <a href="{{ route('admin.msgsettings.blocked.export') }}">Export the current list</a>. Max 512 KB.</p></div>
            <div class="agui-form-group"><label style="display:flex;gap:.5rem;align-items:center;"><input type="checkbox" name="replace" value="1"> Replace the whole list (otherwise the file is added to it)</label></div>
            <button class="agui-btn agui-btn-primary" type="submit">Upload CSV</button>
        </form>
    </div>
</div></div>

<div class="agui-card"><div class="agui-card-body">
    <form method="GET" action="{{ route('admin.msgsettings') }}" class="agui-btn-row agui-btn-row--left" style="margin-bottom:.75rem">
        <input class="agui-form-control" type="search" name="q" value="{{ $search }}" placeholder="Search the list" maxlength="100" style="max-width:280px">
        <label style="display:inline-flex;gap:.4rem;align-items:center;">Show
            <select class="agui-form-control" name="per_page" onchange="this.form.submit()" style="width:auto">
                @foreach ($perPageOptions as $n)<option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>@endforeach
            </select> per page</label>
        <button class="agui-btn agui-btn-sm agui-btn-outline" type="submit">Search</button>
    </form>
    <form method="POST" action="{{ route('admin.msgsettings.blocked.remove') }}" data-confirm="Remove the ticked entries from the blocked list?">
        @csrf @method('DELETE')
        @if ($blocked->isNotEmpty())
            <div class="bulk-bar"><label class="bulk-all"><input type="checkbox" id="blockAll"> Select all on this page</label>
                <span class="muted">Showing {{ $blocked->firstItem() }}&ndash;{{ $blocked->lastItem() }} of {{ $blocked->total() }}</span></div>
        @endif
        @forelse ($blocked as $b)
            <label class="dash-row" style="justify-content:flex-start"><input type="checkbox" name="ids[]" value="{{ $b->id }}"> <code>{{ $b->pattern }}</code> <span class="muted">{{ $b->note }}</span></label>
        @empty
            <p class="muted">Nothing on the list{{ $search ? ' matches that search' : '' }}.</p>
        @endforelse
        @if ($blocked->isNotEmpty())<p style="margin-bottom:0"><button class="agui-btn agui-btn-sm agui-btn-danger" type="submit">Remove ticked</button></p>@endif
    </form>
    {{ $blocked->links('admin.partials.pagination', ['prevLabel' => 'Previous', 'nextLabel' => 'Next']) }}
</div></div>
<script>
var blockAll = document.getElementById('blockAll');
if (blockAll) blockAll.addEventListener('change', function () {
    this.form.querySelectorAll('input[name="ids[]"]').forEach(function (c) { c.checked = blockAll.checked; });
});
document.getElementById('importForm').addEventListener('submit', function (e) {
    if (this.replace.checked && !confirm('Replace the whole blocked list with this file?')) e.preventDefault();
});
</script>
@endsection
