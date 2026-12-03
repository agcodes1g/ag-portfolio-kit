@extends('layouts.admin')
@section('title', $isNew ? 'Add app' : 'Edit app')
@section('content')
<div class="agui-page-header">
    <div><h1>{{ $isNew ? 'Add app' : 'Edit app' }}</h1><p class="agui-breadcrumb"><a href="{{ route('admin.showcase.index') }}">Apps</a> &rsaquo; {{ $isNew ? 'New' : $item->title }}</p></div>
</div>
@if ($errors->any())<div class="agui-alert agui-alert-danger">{{ $errors->first() }}</div>@endif
<form class="agui-card" method="POST" enctype="multipart/form-data"
      action="{{ $isNew ? route('admin.showcase.store') : route('admin.showcase.update', $item) }}">
    @csrf @unless ($isNew) @method('PUT') @endunless
    <div class="agui-card-body">
        <div class="agui-form-group"><label class="agui-form-label">Heading (app name)</label>
            <input class="agui-form-control" name="title" value="{{ old('title', $item->title) }}" required maxlength="150"></div>
        <div class="agui-form-group"><label class="agui-form-label">Short description (card text)</label>
            <textarea class="agui-form-control" name="summary" rows="2" maxlength="500">{{ old('summary', $item->summary) }}</textarea></div>
        <div class="agui-form-group"><label class="agui-form-label">Write-up (optional)</label>
            <p class="agui-form-hint">Markdown is supported (## headings, **bold**, lists, links). Raw HTML is stripped.</p>
            <textarea class="agui-form-control" name="body" rows="8" maxlength="20000">{{ old('body', $item->body) }}</textarea></div>
        <div class="two-col">
            <div class="agui-form-group"><label class="agui-form-label">Link to the app / website</label>
                <input class="agui-form-control" type="url" name="url" value="{{ old('url', $item->url) }}" placeholder="https://…" maxlength="500"></div>
            <div class="agui-form-group"><label class="agui-form-label">Button text</label>
                <input class="agui-form-control" name="url_label" value="{{ old('url_label', $item->url_label) }}" placeholder="Visit" maxlength="60"></div>
        </div>
        <div class="agui-form-group">
            <label style="display:flex;gap:.5rem;align-items:center;font-weight:600;"><input type="checkbox" name="show_link" value="1" @checked(old('show_link', $item->show_link ?? true))> Show the link button on the site</label>
            <p class="agui-form-hint">The button (e.g. "Live Site") that opens the link above, on the app card and on the app's page. Off = the button is hidden but the link is kept, so you can switch it back on later. It also needs a link to be filled in.</p>
        </div>
        <div class="two-col">
            <div class="agui-form-group"><label class="agui-form-label">Status</label>
                <select class="agui-form-control" name="status">
                    <option value="draft" @selected(old('status', $item->status ?? 'draft') === 'draft')>Draft (hidden)</option>
                    <option value="published" @selected(old('status', $item->status) === 'published')>Published (visible)</option>
                </select></div>
            <div class="agui-form-group"><label class="agui-form-label">Order (small number first)</label>
                <input class="agui-form-control" type="number" name="sort_order" value="{{ old('sort_order', $item->sort_order ?? 0) }}" min="0" max="9999"></div>
        </div>
        <div class="agui-form-group"><label class="agui-form-label">Add images (optional)</label>
            <p class="agui-form-hint">JPG, PNG or WebP, up to 5 MB each, up to 12 at a time.</p>
            <input class="agui-form-control" type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp"></div>
        <div class="agui-btn-row"><button class="agui-btn agui-btn-primary" type="submit">Save</button></div>
    </div>
</form>

@unless ($isNew)
    @if ($item->images->isNotEmpty())
        <div class="agui-card agui-mt-md"><div class="agui-card-body">
            <h3 style="margin-top:0">Images</h3>
            <div class="thumbs">
                @foreach ($item->images as $img)
                    <form method="POST" action="{{ route('admin.showcase.images.destroy', [$item, $img]) }}" class="thumb">
                        @csrf @method('DELETE')
                        <img src="{{ $img->url() }}" alt="">
                        <button class="agui-btn agui-btn-sm agui-btn-danger" type="submit">Remove</button>
                    </form>
                @endforeach
            </div>
        </div></div>
    @endif
    <div class="agui-card agui-mt-md"><div class="agui-card-body">
        <h3 style="margin-top:0">Delete this app</h3>
        <form method="POST" action="{{ route('admin.showcase.destroy', $item) }}" class="agui-btn-row">
            @csrf @method('DELETE')
            <input class="agui-form-control" style="max-width:260px" name="confirm" placeholder="Type DELETE to confirm" autocomplete="off">
            <button class="agui-btn agui-btn-danger" type="submit">Delete</button>
        </form>
    </div></div>
@endunless
@endsection
