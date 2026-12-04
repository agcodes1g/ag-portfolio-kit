{{-- Settings card shown above the section editor when editing a sub-portfolio page. Expects $page. --}}
<div class="agui-card agui-mb-lg"><div class="agui-card-body">
    <h3 style="margin-top:0">Page settings</h3>
    <form method="POST" action="{{ route('admin.pages.update', $page) }}">
        @csrf @method('PUT')
        <div class="two-col">
            <div class="agui-form-group"><label class="agui-form-label">Title (browser tab, admin list)</label>
                <input class="agui-form-control" name="title" value="{{ old('title', $page->title) }}" required maxlength="150"></div>
            <div class="agui-form-group"><label class="agui-form-label">Link name</label>
                <input class="agui-form-control" name="slug" value="{{ old('slug', $page->slug) }}" required maxlength="80">
                <p class="agui-form-hint">Public address: <code>{{ url('/p') }}/<strong>{{ $page->slug }}</strong></code></p></div>
            <div class="agui-form-group"><label class="agui-form-label">Status</label>
                <select class="agui-form-control" name="status">
                    <option value="draft" @selected($page->status === 'draft')>Draft (link shows "not found")</option>
                    <option value="published" @selected($page->status === 'published')>Published (anyone with the link can open it)</option>
                </select></div>
            <div class="agui-form-group"><label class="agui-form-label">Expires (optional)</label>
                <input class="agui-form-control" type="datetime-local" name="expires_at" value="{{ old('expires_at', $page->expires_at?->format('Y-m-d\TH:i')) }}">
                <p class="agui-form-hint">After this date the link stops working. Handy for one-off applications.</p></div>
            <div class="agui-form-group"><label class="agui-form-label">Resume offered on this page (optional)</label>
                <select class="agui-form-control" name="resume_id">
                    <option value="">The live resume</option>
                    @foreach (\App\Models\Resume::orderByDesc('id')->get() as $r)<option value="{{ $r->id }}" @selected((int) old('resume_id', $page->resume_id) === $r->id)>{{ $r->title }}</option>@endforeach
                </select>
                <p class="agui-form-hint">Visitors see it only if you also <strong>Show</strong> the Resume section below.</p></div>
        </div>
        <div class="agui-form-group">
            <label style="display:flex;gap:.5rem;align-items:center;"><input type="checkbox" name="show_home_link" value="1" @checked($page->show_home_link)> Show a "Home" link back to the main portfolio</label>
            <p class="agui-form-hint">Off by default: this page then has no link at all to your main site.</p>
        </div>
        <div class="agui-form-group">
            <label style="display:flex;gap:.5rem;align-items:center;"><input type="checkbox" name="bypass_lockdown" value="1" @checked($page->bypass_lockdown)> Reachable while the site is in Dev or Private mode</label>
            <p class="agui-form-hint">Off by default. When on (and the page is published), anyone with this page's link can open it even while visitors are locked out of everything else. Only this page: it still links nowhere else.</p>
        </div>
        <div class="agui-btn-row"><button class="agui-btn agui-btn-primary" type="submit">Save page settings</button></div>
    </form>
    <hr style="border:0;border-top:1px solid var(--ash-line);margin:1.25rem 0">
    <form method="POST" action="{{ route('admin.pages.destroy', $page) }}" class="agui-btn-row">
        @csrf @method('DELETE')
        <input class="agui-form-control" style="max-width:260px" name="confirm" placeholder="Type DELETE to remove this page" autocomplete="off">
        <button class="agui-btn agui-btn-danger" type="submit">Delete page</button>
    </form>
</div></div>
