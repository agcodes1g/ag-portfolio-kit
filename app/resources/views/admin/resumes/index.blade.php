@extends('layouts.admin')
@section('title', 'Resumes')
@section('content')
<div class="agui-page-header">
    <div><h1>Resumes</h1><p class="agui-breadcrumb">Upload versions, choose the live one and what the button on your site does.</p></div>
    <div><a class="agui-btn agui-btn-outline" href="{{ route('admin.resumes.log') }}">&#9776; Audit log</a></div>
</div>
@if ($errors->any())<div class="agui-alert agui-alert-danger">{{ $errors->first() }}</div>@endif

@if (! $sectionOn)
    <div class="agui-alert agui-alert-info">The <strong>Resume</strong> section is hidden on your home page. Show it in <a href="{{ route('admin.home_content.index') }}#section-resume">Home Page Content</a> when you are ready.</div>
@elseif (! $live)
    <div class="agui-alert agui-alert-info">The Resume section is on but no version is live, so visitors do not see it yet.</div>
@endif

<div class="agui-card agui-mb-lg"><div class="agui-card-header"><h3 style="margin:0">What the button does</h3></div><div class="agui-card-body">
    <form method="POST" action="{{ route('admin.resumes.settings') }}">@csrf
        @foreach (\App\Support\Resumes::MODES as $key => $label)
            <label style="display:flex;gap:.6rem;align-items:center;min-height:36px;"><input type="radio" name="action" value="{{ $key }}" @checked(\App\Support\Resumes::mode() === $key)> {{ $label }}</label>
        @endforeach
        <p class="agui-form-hint">Visitors always enter an e-mail address first, and every request is logged. Only "send a link" proves the address is theirs. "View only" removes the download button but cannot stop screenshots or a determined copier.</p>
        @if ($mailIsLog && \App\Support\Resumes::mode() === 'email')<div class="agui-alert agui-alert-danger">Mail is not set up here (MAIL_MAILER is "log"), so no link will really be sent.</div>@endif
        <div class="two-col">
            <div class="agui-form-group"><label class="agui-form-label">E-mailed link works for (hours)</label><input class="agui-form-control" type="number" name="link_hours" min="1" max="720" value="{{ \App\Support\Resumes::linkHours() }}"></div>
            <div class="agui-form-group"><label class="agui-form-label">Requests per day (per visitor and per address)</label><input class="agui-form-control" type="number" name="daily_limit" min="1" max="50" value="{{ \App\Support\Resumes::dailyLimit() }}"></div>
            <div class="agui-form-group"><label class="agui-form-label">Delete log entries older than</label>
                <select class="agui-form-control" name="retention_months">@foreach (\App\Support\Resumes::RETENTION as $m => $label)<option value="{{ $m }}" @selected(\App\Support\Resumes::retentionMonths() === $m)>{{ $label }}</option>@endforeach</select></div>
            <div class="agui-form-group"><label style="display:flex;gap:.6rem;align-items:center;min-height:44px;margin-top:1.4rem;"><input type="checkbox" name="check_domain" value="1" @checked(\App\Support\Resumes::checkDomain())> Check that the e-mail domain can receive mail</label></div>
        </div>
        <p class="agui-form-hint">Blocked senders come from <a href="{{ route('admin.msgsettings') }}">Message settings</a>.</p>
        <button class="agui-btn agui-btn-primary" type="submit">Save settings</button>
    </form>
</div></div>

<div class="agui-card agui-mb-lg"><div class="agui-card-header"><h3 style="margin:0">Upload a version</h3></div><div class="agui-card-body">
    <form method="POST" action="{{ route('admin.resumes.store') }}" enctype="multipart/form-data">@csrf
        <div class="two-col">
            <div class="agui-form-group"><label class="agui-form-label">Title</label><input class="agui-form-control" name="title" value="{{ old('title') }}" required maxlength="150" placeholder="e.g. Developer resume, December"></div>
            <div class="agui-form-group"><label class="agui-form-label">Tags (optional)</label><input class="agui-form-control" name="tags" value="{{ old('tags') }}" maxlength="255" placeholder="laravel, remote"></div>
        </div>
        <div class="agui-form-group"><label class="agui-form-label">Note, only you see it (optional)</label><input class="agui-form-control" name="note" value="{{ old('note') }}" maxlength="500"></div>
        <div class="agui-form-group"><label class="agui-form-label">PDF file (up to 5 MB)</label><input class="agui-form-control" type="file" name="file" accept="application/pdf,.pdf" required></div>
        <button class="agui-btn agui-btn-primary" type="submit">Upload</button>
    </form>
</div></div>

<form method="GET" action="{{ route('admin.resumes.index') }}" class="agui-card filter-bar"><div class="agui-card-body">
    <label style="flex:1;min-width:200px;">Search title, tags or note <input class="agui-form-control" type="search" name="q" value="{{ $q }}" maxlength="100"></label>
    <button class="agui-btn agui-btn-primary" type="submit">Search</button>
    @if ($q !== '')<a class="agui-btn agui-btn-outline" href="{{ route('admin.resumes.index') }}">Clear</a>@endif
</div></form>

@if ($resumes->isNotEmpty())
    @include('admin.resumes.bulk', ['action' => route('admin.resumes.destroy'), 'noun' => 'resume(s)'])
@endif

@forelse ($resumes as $r)
    <div class="agui-card agui-mb-md"><div class="agui-card-body">
        <div class="msg-head">
            <label class="msg-who"><input type="checkbox" class="js-pick" form="bulk" name="ids[]" value="{{ $r->id }}" aria-label="Select {{ $r->title }}">
                <span><strong>{{ $r->title }}</strong> @if ($r->is_live)<span class="status-pill is-on">Live</span>@endif</span></label>
            <small class="muted">{{ $r->created_at->format('j M Y, H:i') }} &middot; {{ number_format($r->size / 1024) }} KB</small>
        </div>
        @if ($r->tags)<p style="margin:.4rem 0 0">@foreach (array_filter(array_map('trim', explode(',', $r->tags))) as $t)<a class="agui-badge" href="{{ route('admin.resumes.index', ['q' => $t]) }}">{{ $t }}</a> @endforeach</p>@endif
        @if ($r->note)<p class="muted" style="margin:.4rem 0 0">{{ $r->note }}</p>@endif
        <div class="agui-btn-row agui-btn-row--left agui-mt-md">
            <a class="agui-btn agui-btn-sm agui-btn-outline" href="{{ route('admin.resumes.file', $r) }}" target="_blank">View</a>
            <a class="agui-btn agui-btn-sm agui-btn-outline" href="{{ route('admin.resumes.file', [$r, 'download' => 1]) }}">Download</a>
            @unless ($r->is_live)<form method="POST" action="{{ route('admin.resumes.live', $r) }}">@csrf<button class="agui-btn agui-btn-sm btn-show" type="submit">Make live</button></form>@endunless
            <form method="POST" action="{{ route('admin.resumes.destroy') }}" onsubmit="var v=prompt('Type DELETE to remove this resume'); if(v!=='DELETE') return false; this.confirm.value=v;">@csrf
                <input type="hidden" name="ids[]" value="{{ $r->id }}"><input type="hidden" name="confirm" value="">
                <button class="agui-btn agui-btn-sm agui-btn-danger" type="submit">Delete</button></form>
        </div>
        <details class="agui-mt-sm"><summary style="cursor:pointer;min-height:36px;display:flex;align-items:center;">Edit title, tags or note</summary>
            <form method="POST" action="{{ route('admin.resumes.update', $r) }}" class="agui-mt-sm">@csrf @method('PUT')
                <input class="agui-form-control agui-mb-sm" name="title" value="{{ $r->title }}" required maxlength="150" aria-label="Title">
                <input class="agui-form-control agui-mb-sm" name="tags" value="{{ $r->tags }}" maxlength="255" aria-label="Tags" placeholder="Tags">
                <input class="agui-form-control agui-mb-sm" name="note" value="{{ $r->note }}" maxlength="500" aria-label="Note" placeholder="Note">
                <button class="agui-btn agui-btn-sm agui-btn-primary" type="submit">Save details</button>
            </form>
        </details>
    </div></div>
@empty
    <div class="agui-card"><div class="agui-card-body">{{ $q !== '' ? 'Nothing matches that search.' : 'No resumes uploaded yet.' }}</div></div>
@endforelse

{{ $resumes->links('admin.partials.pagination') }}
@endsection
