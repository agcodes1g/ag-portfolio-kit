@extends('layouts.admin')
@section('title', 'Messages')
@section('content')
@php $keep = array_filter(['from' => $from, 'to' => $to, 'per_page' => $perPage === 10 ? null : $perPage]); @endphp
<div class="agui-page-header">
    <div><h1>Messages</h1><p class="agui-breadcrumb">Enquiries from the contact form, newest first.</p></div>
    <div><a class="agui-btn agui-btn-outline" href="{{ route('admin.msgsettings') }}">&#9881; Message settings</a></div>
</div>
@if ($errors->any())<div class="agui-alert agui-alert-danger">{{ $errors->first() }}</div>@endif

<div class="tabs" role="tablist">
    <a class="tab {{ $tab === 'pending' ? 'is-active' : '' }}" href="{{ route('admin.messages.index', $keep + ['tab' => 'pending']) }}">Pending <span class="tab-count">{{ $counts['pending'] }}</span></a>
    <a class="tab {{ $tab === 'completed' ? 'is-active' : '' }}" href="{{ route('admin.messages.index', $keep + ['tab' => 'completed']) }}">Completed <span class="tab-count">{{ $counts['completed'] }}</span></a>
</div>

<form method="GET" action="{{ route('admin.messages.index') }}" class="agui-card filter-bar"><div class="agui-card-body">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <label>From <input class="agui-form-control" type="date" name="from" value="{{ $from }}"></label>
    <label>To <input class="agui-form-control" type="date" name="to" value="{{ $to }}"></label>
    <label>Per page
        <select class="agui-form-control" name="per_page" onchange="this.form.submit()">
            @foreach ($perPageOptions as $n)<option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>@endforeach
        </select></label>
    <button class="agui-btn agui-btn-primary" type="submit">Filter</button>
    @if ($from || $to)<a class="agui-btn agui-btn-outline" href="{{ route('admin.messages.index', ['tab' => $tab, 'per_page' => $perPage]) }}">Clear dates</a>@endif
</div></form>

@if ($messages->isNotEmpty())
<form id="bulk" method="POST" action="{{ route('admin.messages.bulk') }}">@csrf<input type="hidden" name="confirm" value=""></form>
<div class="bulk-bar">
    <label class="bulk-all"><input type="checkbox" id="checkAll"> Select all on this page</label>
    <span class="muted" id="selCount">0 selected</span>
    @if ($tab === 'pending')
        <button class="agui-btn agui-btn-sm agui-btn-outline js-bulk" form="bulk" name="action" value="read" disabled>Mark selected read</button>
    @else
        <button class="agui-btn agui-btn-sm agui-btn-outline js-bulk" form="bulk" name="action" value="unread" disabled>Move selected to Pending</button>
    @endif
    <button class="agui-btn agui-btn-sm agui-btn-danger js-bulk" form="bulk" name="action" value="delete" disabled>Delete selected</button>
</div>
@endif

@forelse ($messages as $m)
    <div class="agui-card msg {{ $m->read_at ? '' : 'is-unread' }}">
        <div class="agui-card-body">
            <div class="msg-head">
                <label class="msg-who"><input type="checkbox" class="js-pick" form="bulk" name="ids[]" value="{{ $m->id }}" aria-label="Select message from {{ $m->name }}">
                    <span><strong>{{ $m->name }}</strong> &middot; <a href="mailto:{{ $m->email }}">{{ $m->email }}</a></span></label>
                <small class="muted">{{ $m->created_at->format('j M Y, H:i') }}
                    @if ($m->notify_status === 'failed')<span class="agui-badge is-warn">email not delivered</span>@elseif ($m->notify_status === 'sent')<span class="agui-badge">emailed</span>@endif</small>
            </div>
            <p style="white-space:pre-wrap;margin:.75rem 0;">{{ $m->message }}</p>
            <div class="agui-btn-row agui-btn-row--left">
                <form method="POST" action="{{ route('admin.messages.read', $m) }}">@csrf
                    <button class="agui-btn agui-btn-sm agui-btn-outline" type="submit">{{ $m->read_at ? 'Move to Pending' : 'Mark read' }}</button></form>
                <form method="POST" action="{{ route('admin.messages.destroy', $m) }}" onsubmit="var v=prompt('Type DELETE to remove this message'); if(v!=='DELETE') return false; this.confirm.value=v;">
                    @csrf @method('DELETE')<input type="hidden" name="confirm" value="">
                    <button class="agui-btn agui-btn-sm agui-btn-danger" type="submit">Delete</button></form>
            </div>
        </div>
    </div>
@empty
    <div class="agui-card"><div class="agui-card-body">{{ $tab === 'pending' ? 'No pending messages' : 'No completed messages' }}{{ ($from || $to) ? ' in that date range' : '' }}.</div></div>
@endforelse

{{ $messages->links('admin.partials.pagination') }}

<script>
(function () {
    var all = document.getElementById('checkAll'), form = document.getElementById('bulk');
    if (!all || !form) return;
    var picks = Array.prototype.slice.call(document.querySelectorAll('.js-pick'));
    function sync() {
        var n = picks.filter(function (p) { return p.checked; }).length;
        document.getElementById('selCount').textContent = n + ' selected';
        document.querySelectorAll('.js-bulk').forEach(function (b) { b.disabled = n === 0; });
        all.checked = n === picks.length; all.indeterminate = n > 0 && n < picks.length;
    }
    all.addEventListener('change', function () { picks.forEach(function (p) { p.checked = all.checked; }); sync(); });
    picks.forEach(function (p) { p.addEventListener('change', sync); });
    form.addEventListener('submit', function (e) {
        if (!e.submitter || e.submitter.value !== 'delete') return;
        var v = prompt('Type DELETE to remove the selected messages');
        if (v !== 'DELETE') { e.preventDefault(); return; }
        form.querySelector('[name=confirm]').value = v;
    });
    sync();
})();
</script>
@endsection
