@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
@php
    $sections = \App\Support\HomeSections::ordered();
    $toggleable = collect($sections)->filter(fn ($s) => ($s['toggleable'] ?? true) && ! empty($s['view']));
    $shown = $toggleable->filter(fn ($s) => $s['active'])->count();
    $unread = \App\Models\ContactMessage::whereNull('read_at')->count();
    $apps = \App\Models\ShowcaseItem::orderBy('sort_order')->orderByDesc('id');
    $appsLive = (clone $apps)->where('status', 'published')->count();
    $appsDraft = (clone $apps)->where('status', '!=', 'published')->count();
    $appsRecent = \App\Models\ShowcaseItem::orderByDesc('created_at')->orderByDesc('id')->limit(5)->get();
    $posts = \App\Models\Post::orderByDesc('created_at')->orderByDesc('id');
    $postsLive = \App\Models\Post::published()->count();
    $postsDraft = \App\Models\Post::count() - $postsLive;
    $postsRecent = (clone $posts)->limit(5)->get();
@endphp
<div class="agui-page-header"><div><h1>Welcome back, {{ auth()->user()->name }}</h1><p class="agui-breadcrumb">Manage everything visitors see on your portfolio.</p></div></div>
<div class="stat-grid">
    <a class="stat" href="{{ route('admin.home_content.index') }}"><b>{{ $shown }}/{{ $toggleable->count() }}</b><span>Home sections shown</span></a>
    <a class="stat" href="{{ route('admin.settings') }}"><b>{{ strtoupper(\App\Support\SiteMode::mode()) }}</b><span>Site mode {{ \App\Support\SiteMode::isLocked() ? "(visitors locked out)" : "(open to visitors)" }}</span></a>
    <a class="stat" href="{{ route('admin.messages.index') }}"><b>{{ $unread }}</b><span>Unread messages</span></a>
</div>
<div class="dash-cards">
    <div class="agui-card dash-card is-closed" data-fold="dash-apps" data-pin-default="0"><div class="agui-card-body">
        <div class="fold-head">
            <button type="button" class="fold-toggle" aria-expanded="false" aria-controls="dash-apps-body">
                <span class="fold-title"><strong class="fold-name">Apps</strong><small>{{ $appsLive }} published &middot; {{ $appsDraft }} draft</small></span><span class="fold-chev"></span>
            </button>
            @include('admin.partials.pin-button', ['label' => 'Apps'])
        </div>
        <div class="fold-body" id="dash-apps-body">
        <a class="agui-btn agui-btn-sm agui-btn-primary fold-new" href="{{ route('admin.showcase.create') }}">+ New app</a>
        @forelse ($appsRecent as $a)
            <a class="dash-row" href="{{ route('admin.showcase.edit', $a) }}"><span>{{ $a->title }}</span><span class="agui-badge {{ $a->status === 'published' ? 'is-live' : '' }}">{{ $a->status }}</span></a>
        @empty
            <p class="muted">No apps yet.</p>
        @endforelse
        <a class="dash-more" href="{{ route('admin.showcase.index') }}">View all apps ({{ $appsLive + $appsDraft }}) &rarr;</a>
        </div>
    </div></div>
    <div class="agui-card dash-card is-closed" data-fold="dash-blog" data-pin-default="0"><div class="agui-card-body">
        <div class="fold-head">
            <button type="button" class="fold-toggle" aria-expanded="false" aria-controls="dash-blog-body">
                <span class="fold-title"><strong class="fold-name">Blog</strong><small>{{ $postsLive }} published &middot; {{ $postsDraft }} draft</small></span><span class="fold-chev"></span>
            </button>
            @include('admin.partials.pin-button', ['label' => 'Blog'])
        </div>
        <div class="fold-body" id="dash-blog-body">
        <a class="agui-btn agui-btn-sm agui-btn-primary fold-new" href="{{ route('admin.posts.create') }}">+ New post</a>
        @forelse ($postsRecent as $p)
            <a class="dash-row" href="{{ route('admin.posts.edit', $p) }}"><span>{{ $p->title }}</span><span class="agui-badge {{ $p->status === 'published' ? 'is-live' : '' }}">{{ $p->status }}</span></a>
        @empty
            <p class="muted">No posts yet.</p>
        @endforelse
        <a class="dash-more" href="{{ route('admin.posts.index') }}">View all posts ({{ $postsLive + $postsDraft }}) &rarr;</a>
        </div>
    </div></div>
</div>
<div class="agui-card" style="margin-top:1.25rem"><div class="agui-card-body">
    <h3 style="margin-top:0">Quick actions</h3>
    <div class="agui-btn-row agui-btn-row--left">
        <a class="agui-btn agui-btn-primary" href="{{ route('admin.home_content.index') }}">Edit home page</a>
        <a class="agui-btn agui-btn-secondary" href="{{ route('home') }}" target="_blank">View site &nearr;</a>
    </div>
</div></div>
@endsection
