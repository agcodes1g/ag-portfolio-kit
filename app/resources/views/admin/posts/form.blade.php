@extends('layouts.admin')
@section('title', $isNew ? 'New post' : 'Edit post')
@section('content')
@php $selected = old('topics', $post->topics->pluck('id')->all()); @endphp
<div class="agui-page-header">
    <div><h1>{{ $isNew ? 'New post' : 'Edit post' }}</h1><p class="agui-breadcrumb"><a href="{{ route('admin.posts.index') }}">Blog</a> &rsaquo; {{ $isNew ? 'New' : $post->title }}</p></div>
</div>
@if ($errors->any())<div class="agui-alert agui-alert-danger">{{ $errors->first() }}</div>@endif
<form class="agui-card" method="POST" enctype="multipart/form-data"
      action="{{ $isNew ? route('admin.posts.store') : route('admin.posts.update', $post) }}">
    @csrf @unless ($isNew) @method('PUT') @endunless
    <div class="agui-card-body">
        <div class="agui-form-group"><label class="agui-form-label">Title</label>
            <input class="agui-form-control" name="title" value="{{ old('title', $post->title) }}" required maxlength="200"></div>
        <div class="agui-form-group"><label class="agui-form-label">Short excerpt (shown on cards)</label>
            <textarea class="agui-form-control" name="excerpt" rows="2" maxlength="500">{{ old('excerpt', $post->excerpt) }}</textarea></div>
        <div class="agui-form-group"><label class="agui-form-label">Content</label>
            <p class="agui-form-hint">Markdown is supported (## headings, **bold**, lists, links, images by URL). Raw HTML is stripped.</p>
            <textarea class="agui-form-control" name="body" rows="16">{{ old('body', $post->body) }}</textarea></div>
        <div class="agui-form-group"><label class="agui-form-label">Topics</label>
            <div class="agui-btn-row">
                @forelse ($topics as $t)
                    <label class="chip"><input type="checkbox" name="topics[]" value="{{ $t->id }}" @checked(in_array($t->id, $selected))> {{ $t->name }}</label>
                @empty <span class="muted">Create topics on the Blog page first.</span> @endforelse
            </div></div>
        <div class="agui-form-group"><label class="agui-form-label">Cover image (optional)</label>
            @if ($post->coverUrl())
                <div class="agui-mb-sm"><img src="{{ $post->coverUrl() }}" alt="" style="max-height:90px;border-radius:8px"></div>
                <label style="display:block;font-size:.85rem"><input type="checkbox" name="remove_cover" value="1"> Remove cover image</label>
            @endif
            <input class="agui-form-control" type="file" name="cover" accept="image/jpeg,image/png,image/webp"></div>
        <div class="two-col">
            <div class="agui-form-group"><label class="agui-form-label">Status</label>
                <select class="agui-form-control" name="status">
                    <option value="draft" @selected(old('status', $post->status ?? 'draft') === 'draft')>Draft (hidden)</option>
                    <option value="published" @selected(old('status', $post->status) === 'published')>Published</option>
                </select></div>
            <div class="agui-form-group"><label class="agui-form-label">Publish date (optional)</label>
                <p class="agui-form-hint">Future date = scheduled. Blank = now when published.</p>
                <input class="agui-form-control" type="datetime-local" name="published_at" value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}"></div>
        </div>
        <div class="agui-btn-row"><button class="agui-btn agui-btn-primary" type="submit">Save</button>
            @unless ($isNew && false)<a class="agui-btn agui-btn-outline" href="{{ route('admin.posts.index') }}">Back</a>@endunless</div>
    </div>
</form>
@unless ($isNew)
    <div class="agui-card agui-mt-md"><div class="agui-card-body">
        <h3 style="margin-top:0">Delete this post</h3>
        <form method="POST" action="{{ route('admin.posts.destroy', $post) }}" class="agui-btn-row">
            @csrf @method('DELETE')
            <input class="agui-form-control" style="max-width:260px" name="confirm" placeholder="Type DELETE to confirm" autocomplete="off">
            <button class="agui-btn agui-btn-danger" type="submit">Delete</button>
        </form>
    </div></div>
@endunless
@endsection
