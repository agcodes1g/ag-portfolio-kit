@extends('layouts.admin')
@section('title', 'Settings')
@section('content')
<div class="agui-page-header"><div><h1>Settings</h1><p class="agui-breadcrumb">Site-wide switches and your account.</p></div></div>
@if ($errors->any())<div class="agui-alert agui-alert-danger">{{ $errors->first() }}</div>@endif

<div class="agui-card agui-mb-lg"><div class="agui-card-body">
    <h3 style="margin-top:0">Site visibility <span class="agui-badge {{ $siteMode === 'public' ? 'is-live' : '' }}" style="font-size:.75rem;vertical-align:middle;">{{ strtoupper($siteMode) }}</span></h3>
    <p class="agui-form-hint">Master switch for the whole public site. In Dev or Private mode <strong>everything</strong> is closed to visitors and bots (home, apps, blog, contact form, every other address): they only ever see the holding page. The admin area stays open, and while you are signed in you still see the real site with a banner.</p>
    <form method="POST" action="{{ route('admin.settings.sitemode') }}">
        @csrf
        <label style="display:flex;gap:.5rem;margin-bottom:.5rem;"><input type="radio" name="site_mode" value="public" @checked($siteMode === 'public')> <span><strong>Public</strong>: the normal portfolio, everything open.</span></label>
        <label style="display:flex;gap:.5rem;margin-bottom:.5rem;"><input type="radio" name="site_mode" value="dev" @checked($siteMode === 'dev')> <span><strong>Dev mode</strong> (lockdown): "under development" page with spinning gears and a heartbeat line.</span></label>
        <label style="display:flex;gap:.5rem;margin-bottom:1rem;"><input type="radio" name="site_mode" value="private" @checked($siteMode === 'private')> <span><strong>Private mode</strong> (lockdown): a clean "we'll be back soon" page.</span></label>
        <div class="two-col">
            <div class="agui-form-group"><label class="agui-form-label">Holding page title (optional)</label><input class="agui-form-control" name="holding_title" maxlength="80" value="{{ old('holding_title', \App\Models\AppSetting::get('site.holding_title')) }}" placeholder="Blank = default wording"></div>
            <div class="agui-form-group"><label class="agui-form-label">Holding page message (optional)</label><input class="agui-form-control" name="holding_message" maxlength="300" value="{{ old('holding_message', \App\Models\AppSetting::get('site.holding_message')) }}" placeholder="Blank = default wording"></div>
        </div>
        <p class="agui-form-hint">Sub-portfolio pages can opt in to stay reachable by their link during a lockdown (tick it in that page's settings).</p>
        <button class="agui-btn agui-btn-primary" type="submit">Save site visibility</button>
    </form>
</div></div>

<div class="agui-card agui-mb-lg"><div class="agui-card-body">
    <h3 style="margin-top:0">Anti-scraping <span class="agui-badge {{ $scrapeEnabled ? 'is-live' : '' }}" style="font-size:.75rem;vertical-align:middle;">{{ $scrapeEnabled ? 'ON' : 'OFF' }}</span></h3>
    <p class="agui-form-hint">Makes copying your site harder. It cannot stop a determined person, but it stops most bots. While on:</p>
    <ul class="agui-form-hint" style="margin-top:0">
        <li>each visitor address is limited to 60 page views a minute (people never reach this);</li>
        <li>known scraper tools and AI crawlers (GPTBot, ClaudeBot, CCBot, Bytespider, python-requests, curl, wget and similar) get a blank 403;</li>
        <li><code>robots.txt</code> and page tags tell AI crawlers not to use your content;</li>
        <li>a hidden trap link bans any bot that follows it for 24 hours;</li>
        <li>your email and phone are not written into the page source as plain text (visitors with JavaScript see them normally).</li>
    </ul>
    <p class="agui-form-hint">Search engines (Google, Bing) are not blocked. Signed-in admins are never blocked. For the strongest protection also put Cloudflare in front of the site.</p>
    <form method="POST" action="{{ route('admin.settings.antiscrape') }}">
        @csrf
        <div class="agui-form-group"><label style="display:flex;gap:.6rem;align-items:center;font-weight:600;"><input type="checkbox" name="scrape_enabled" value="1" @checked($scrapeEnabled)> Anti-scraping ON</label></div>
        <button class="agui-btn agui-btn-primary" type="submit">Save anti-scraping</button>
    </form>
</div></div>

<div class="agui-card agui-mb-lg"><div class="agui-card-body">
    <h3 style="margin-top:0">Contact messages</h3>
    <p class="agui-form-hint">Email notifications, how many messages one visitor may send per day, and the blocked sender list (with CSV upload).</p>
    <a class="agui-btn agui-btn-primary" href="{{ route('admin.msgsettings') }}">Message settings</a>
</div></div>

<div class="agui-card agui-mb-lg"><div class="agui-card-body">
    <h3 style="margin-top:0">AI assistant</h3>
    <p class="agui-form-hint">Master control for AI-written posts and content updates. <strong>The AI provider itself is not connected yet</strong>: these switches are the safety gate every AI feature will obey.</p>
    <form method="POST" action="{{ route('admin.settings.ai') }}">
        @csrf
        <div class="agui-form-group">
            <label style="display:flex;gap:.6rem;align-items:center;font-weight:600;"><input type="checkbox" name="ai_enabled" value="1" @checked($aiEnabled)> AI features ON (master switch)</label>
            <p class="agui-form-hint">Off = no AI feature runs and no AI buttons appear anywhere. This is the default.</p>
        </div>
        <div class="agui-form-group">
            <label class="agui-form-label">When AI proposes a post or update</label>
            <label style="display:flex;gap:.5rem;margin-bottom:.4rem;"><input type="radio" name="ai_mode" value="review" @checked($aiMode === 'review')> <span><strong>Review first</strong> (recommended): AI writes to a separate draft; nothing goes live until you approve it.</span></label>
            <label style="display:flex;gap:.5rem;"><input type="radio" name="ai_mode" value="direct" @checked($aiMode === 'direct')> <span><strong>Post directly</strong>: AI changes go live immediately (the previous version is kept so you can revert).</span></label>
        </div>
        <button class="agui-btn agui-btn-primary" type="submit">Save AI settings</button>
    </form>
</div></div>

<div class="agui-card"><div class="agui-card-body">
    <h3 style="margin-top:0">Sign-in page</h3>
    <form method="POST" action="{{ route('admin.settings.signin') }}">
        @csrf
        <div class="agui-form-group">
            <label style="display:flex;gap:.6rem;align-items:center;font-weight:600;"><input type="checkbox" name="password_reset" value="1" @checked($resetEnabled)> Show the "Forgot password?" link</label>
            <p class="agui-form-hint">On = admins can request a reset link by email (needs working MAIL_* settings). Off (default) = the link is hidden and the reset pages do not exist. Two-step sign-in still applies after a reset.</p>
        </div>
        <button class="agui-btn agui-btn-primary" type="submit">Save</button>
    </form>
    <p class="agui-form-hint" style="margin-bottom:0">Your email, password and two-step sign-in are under <a href="{{ route('admin.profile') }}">My profile</a>. Other admins: <a href="{{ route('admin.users.index') }}">Admin users</a>.</p>
</div></div>
@endsection
