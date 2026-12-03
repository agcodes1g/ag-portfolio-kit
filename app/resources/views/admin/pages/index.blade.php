@extends('layouts.admin')
@section('title', 'Sub-portfolio pages')
@section('content')
<div class="agui-page-header"><div><h1>Sub-portfolio pages</h1>
    <p class="agui-breadcrumb">Independent pages with their own content and styling, e.g. one tailored page per job application. They are <strong>unlisted</strong>: not linked from the main site and hidden from search engines. Share the link yourself.</p></div></div>

<div class="agui-card agui-mb-lg"><div class="agui-card-body">
    <h3 style="margin-top:0">New page</h3>
    @if ($errors->any())<div class="agui-alert agui-alert-danger">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('admin.pages.store') }}" class="two-col">
        @csrf
        <div class="agui-form-group"><label class="agui-form-label">Title</label>
            <input class="agui-form-control" name="title" required maxlength="150" placeholder="e.g. Application: Acme Corp, Laravel Developer" value="{{ old('title') }}"></div>
        <div class="agui-form-group"><label class="agui-form-label">Link name (optional)</label>
            <input class="agui-form-control" name="slug" maxlength="80" placeholder="auto: title + random letters" value="{{ old('slug') }}">
            <p class="agui-form-hint">Lowercase letters, numbers and dashes. A random ending (the default) makes the link hard to guess.</p></div>
        <div class="agui-btn-row"><button class="agui-btn agui-btn-primary" type="submit">Create draft page</button></div>
    </form>
</div></div>

@forelse ($pages as $p)
    <div class="agui-card agui-mb-sm"><div class="agui-card-body row-line">
        <div>
            <strong>{{ $p->title }}</strong>
            <span class="agui-badge {{ $p->status === 'published' ? 'is-live' : '' }}">{{ $p->status }}{{ $p->expires_at?->isPast() ? ' (expired)' : '' }}</span>
            <div class="muted">{{ $p->url() }}</div>
        </div>
        <div class="agui-btn-row">
            <a class="agui-btn agui-btn-sm agui-btn-primary" href="{{ route('admin.pages.content.index', $p) }}">Edit</a>
            <a class="agui-btn agui-btn-sm agui-btn-outline" href="{{ route('page.show', $p->slug) }}" target="_blank" rel="noopener">{{ $p->status === 'published' && ! $p->expires_at?->isPast() ? 'View' : 'Preview' }} &nearr;</a>
            <form method="POST" action="{{ route('admin.pages.duplicate', $p) }}">@csrf<button class="agui-btn agui-btn-sm agui-btn-outline">Duplicate</button></form>
        </div>
    </div></div>
@empty
    <div class="agui-card"><div class="agui-card-body">No pages yet.</div></div>
@endforelse
@endsection
