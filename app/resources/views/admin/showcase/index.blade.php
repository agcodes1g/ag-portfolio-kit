@extends('layouts.admin')
@section('title', 'Apps')
@section('content')
<div class="agui-page-header">
    <div><h1>Apps &amp; projects</h1><p class="agui-breadcrumb">The apps and sites you showcase. Only <strong>published</strong> ones appear on the site.</p></div>
    <div class="agui-page-header-actions"><a class="agui-btn agui-btn-primary" href="{{ route('admin.showcase.create') }}">+ Add app</a></div>
</div>
@forelse ($items as $item)
    <div class="agui-card agui-mb-sm"><div class="agui-card-body row-line">
        <div>
            <strong>{{ $item->title }}</strong>
            <span class="agui-badge {{ $item->status === 'published' ? 'is-live' : '' }}">{{ $item->status }}</span>
            <small class="muted">{{ $item->images_count }} image(s)</small>
            @if ($item->summary)<div class="muted">{{ \Illuminate\Support\Str::limit($item->summary, 110) }}</div>@endif
        </div>
        <div class="agui-btn-row">
            <a class="agui-btn agui-btn-sm agui-btn-outline" href="{{ route('admin.showcase.edit', $item) }}">Edit</a>
        </div>
    </div></div>
@empty
    <div class="agui-card"><div class="agui-card-body">No apps yet. Add your first one.</div></div>
@endforelse
@endsection
