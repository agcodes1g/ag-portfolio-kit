@extends('layouts.admin')
@section('title', 'Resume audit log')
@section('content')
<div class="agui-page-header">
    <div><h1>Resume audit log</h1><p class="agui-breadcrumb"><a href="{{ route('admin.resumes.index') }}">Resumes</a> &rsaquo; Audit log, newest first</p></div>
</div>
@if ($errors->any())<div class="agui-alert agui-alert-danger">{{ $errors->first() }}</div>@endif

<form method="GET" action="{{ route('admin.resumes.log') }}" class="agui-card filter-bar"><div class="agui-card-body">
    <label>From <input class="agui-form-control" type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
    <label>To <input class="agui-form-control" type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
    <label>E-mail, title or address <input class="agui-form-control" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100"></label>
    <label>What happened
        <select class="agui-form-control" name="event"><option value="">Everything</option>
            @foreach (\App\Models\ResumeLog::EVENTS as $k => $label)<option value="{{ $k }}" @selected(($filters['event'] ?? '') === $k)>{{ $label }}</option>@endforeach
        </select></label>
    <label>Per page <select class="agui-form-control" name="per_page" onchange="this.form.submit()">@foreach ($perPageOptions as $n)<option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>@endforeach</select></label>
    <button class="agui-btn agui-btn-primary" type="submit">Filter</button>
    <a class="agui-btn agui-btn-outline" href="{{ route('admin.resumes.log') }}">Clear</a>
</div></form>

@if ($logs->isNotEmpty())
    @include('admin.resumes.bulk', ['action' => route('admin.resumes.log.destroy'), 'noun' => 'log entries'])
@endif

@forelse ($logs as $l)
    <div class="agui-card agui-mb-sm"><div class="agui-card-body">
        <div class="msg-head">
            <label class="msg-who"><input type="checkbox" class="js-pick" form="bulk" name="ids[]" value="{{ $l->id }}" aria-label="Select entry for {{ $l->email }}">
                <span><strong>{{ $l->email }}</strong> &middot; <span class="agui-badge {{ in_array($l->event, ['blocked', 'email_failed']) ? 'is-warn' : '' }}">{{ \App\Models\ResumeLog::EVENTS[$l->event] ?? $l->event }}</span></span></label>
            <small class="muted">{{ $l->created_at->format('j M Y, H:i:s') }}</small>
        </div>
        <p class="muted" style="margin:.4rem 0 0;overflow-wrap:anywhere;">{{ $l->resume_title }} &middot; action: {{ \App\Support\Resumes::MODES[$l->mode] ?? $l->mode }} &middot; from: {{ $l->page ? '/p/'.$l->page : 'main site' }} &middot; IP {{ $l->ip }}<br><small>{{ $l->user_agent }}</small></p>
    </div></div>
@empty
    <div class="agui-card"><div class="agui-card-body">No entries{{ array_filter(\Illuminate\Support\Arr::except($filters, 'per_page')) ? ' match those filters' : ' yet' }}.</div></div>
@endforelse

{{ $logs->links('admin.partials.pagination') }}
@endsection
