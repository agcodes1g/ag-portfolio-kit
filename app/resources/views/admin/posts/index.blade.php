@extends('layouts.admin')
@section('title', 'Blog')
@section('content')
<div class="agui-page-header">
    <div><h1>Blog</h1><p class="agui-breadcrumb">Posts and topics. Only <strong>published</strong> posts appear on the site.</p></div>
    <div class="agui-page-header-actions"><a class="agui-btn agui-btn-primary" href="{{ route('admin.posts.create') }}">+ New post</a></div>
</div>
@forelse ($posts as $post)
    <div class="agui-card agui-mb-sm"><div class="agui-card-body row-line">
        <div>
            <strong>{{ $post->title }}</strong>
            <span class="agui-badge {{ $post->status === 'published' ? 'is-live' : '' }}">{{ $post->status }}{{ $post->status === 'published' && $post->published_at?->isFuture() ? ' (scheduled)' : '' }}</span>
            <div class="muted">{{ $post->topics->pluck('name')->implode(', ') ?: 'No topics' }} &middot; {{ $post->updated_at->format('j M Y') }}</div>
        </div>
        <a class="agui-btn agui-btn-sm agui-btn-outline" href="{{ route('admin.posts.edit', $post) }}">Edit</a>
    </div></div>
@empty
    <div class="agui-card"><div class="agui-card-body">No posts yet.</div></div>
@endforelse
{{ $posts->links() }}

<div class="agui-card agui-mt-md"><div class="agui-card-body">
    <h3 style="margin-top:0">Topics</h3>
    <div class="agui-btn-row agui-mb-md">
        @forelse ($topics as $t)
            <form method="POST" action="{{ route('admin.topics.destroy', $t) }}" class="chip" onsubmit="var v=prompt('Type DELETE to remove this topic (posts are kept)'); if(v!=='DELETE') return false; this.confirm.value=v;">
                @csrf @method('DELETE')<input type="hidden" name="confirm" value="">
                {{ $t->name }} <small>({{ $t->posts_count }})</small> <button type="submit" aria-label="Delete topic">&times;</button>
            </form>
        @empty <span class="muted">No topics yet.</span> @endforelse
    </div>
    <form method="POST" action="{{ route('admin.topics.store') }}" class="agui-btn-row">
        @csrf
        <input class="agui-form-control" style="max-width:260px" name="name" placeholder="New topic" required maxlength="80">
        <button class="agui-btn agui-btn-secondary" type="submit">Add topic</button>
    </form>
</div></div>
@endsection
