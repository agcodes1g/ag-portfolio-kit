@php
    // Navigation is data. Every route is also gated server-side (middleware 'admin'); hiding a link is cosmetic only.
    $unread = \App\Models\ContactMessage::whereNull('read_at')->count();
    $navGroups = [
        'Overview' => [
            ['Dashboard', 'admin.dashboard', '&#9632;', true, null],
            ['Messages', 'admin.messages.index', '&#9993;', true, $unread ?: null],
            ['Message settings', 'admin.msgsettings', '&#9874;', true, null],
        ],
        'Site content' => [
            ['Home Page Content', 'admin.home_content.index', '&#9998;', true, null],
            ['Apps', 'admin.showcase.index', '&#9638;', true, null],
            ['Blog', 'admin.posts.index', '&#9776;', true, null],
            ['Resumes', 'admin.resumes.index', '&#9636;', true, null],
            ['Sub-portfolio pages', 'admin.pages.index', '&#10063;', true, null],
        ],
        'Account' => [
            ['My profile', 'admin.profile', '&#9786;', true, null],
            ['Admin users', 'admin.users.index', '&#9823;', true, null],
            ['Settings', 'admin.settings', '&#9881;', true, null],
        ],
        'Help' => [
            ['Manual', 'admin.manual', '&#63;', true, null],
        ],
    ];
    // The manual topic for the screen being viewed (config/manual.php 'help_for').
    $helpAnchor = \App\Support\Manual::anchorFor(request()->route()?->getName());
    $bottomNav = [['Home', 'admin.dashboard', '&#9632;'], ['Content', 'admin.home_content.index', '&#9998;'], ['Inbox', 'admin.messages.index', '&#9993;']];
    $active = fn ($r) => request()->routeIs($r) || request()->routeIs($r.'.*');
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Admin') · {{ config('app.name') }}</title>
    {{-- Applied synchronously before first paint: no theme/sidebar flash. --}}
    <script>
        (function () {
            var h = document.documentElement;
            try {
                var t = localStorage.getItem('ag-theme'); if (t) h.classList.add(t);
                if (localStorage.getItem('ag-collapsed') === '1') h.classList.add('sidebar-collapsed');
            } catch (e) {}
        })();
    </script>
    @include('partials.favicons')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body class="shell">
<div class="shell-backdrop" data-shell="close"></div>
<aside class="shell-sidebar" id="sidebar">
    <div class="shell-brand"><span class="shell-brand__mark">AG</span><span class="shell-label">Portfolio admin</span></div>
    <input type="search" id="navSearch" class="shell-search shell-label" placeholder="Search menu…" autocomplete="off">
    <nav class="shell-nav" id="nav">
        @foreach ($navGroups as $group => $items)
            @php $visible = array_filter($items, fn ($i) => $i[3] && \Illuminate\Support\Facades\Route::has($i[1])); @endphp
            @if ($visible)
                @php $slug = \Illuminate\Support\Str::slug($group); $here = collect($visible)->contains(fn ($i) => $active($i[1])); $waiting = array_sum(array_column($visible, 4)); @endphp
                {{-- Overview starts pinned open; the others start closed unless they hold the current screen. --}}
                <div class="shell-group" data-group data-fold="menu-{{ $slug }}" data-pin-default="{{ $slug === 'overview' ? '1' : '0' }}" data-current="{{ $here ? '1' : '0' }}">
                    <div class="fold-head shell-label">
                        <button type="button" class="fold-toggle" aria-expanded="true" aria-controls="menu-{{ $slug }}">
                            <span class="shell-group__title">{{ $group }}</span>@if ($waiting)<span class="shell-badge">{{ $waiting }}</span>@endif<span class="fold-chev"></span>
                        </button>
                        @include('admin.partials.pin-button', ['label' => $group])
                    </div>
                    <div class="fold-body" id="menu-{{ $slug }}">
                    @foreach ($visible as [$label, $route, $icon, , $badge])
                        <a href="{{ route($route) }}" class="shell-link {{ $active($route) ? 'is-active' : '' }}" data-label="{{ strtolower($label) }}" title="{{ $label }}">
                            <span class="shell-icon">{!! $icon !!}</span><span class="shell-label">{{ $label }}</span>
                            @if ($badge)<span class="shell-badge shell-label">{{ $badge }}</span>@endif
                        </a>
                    @endforeach
                    </div>
                </div>
            @endif
        @endforeach
        <p id="navEmpty" class="shell-label" hidden style="padding:.5rem 1rem;opacity:.7">No matching items</p>
    </nav>
    <div class="shell-foot">
        <div class="shell-tools">
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="shell-tool" title="View site" aria-label="View site">&#8599;</a>
            <button type="button" class="shell-tool" data-shell="theme" title="Toggle light/dark" aria-label="Toggle theme">&#9680;</button>
            <button type="button" class="shell-tool shell-collapse" data-shell="collapse" title="Collapse menu" aria-label="Collapse menu">&#8596;</button>
        </div>
        <div class="shell-me shell-label" title="{{ auth()->user()->email }}">{{ auth()->user()->name }}</div>
        <form method="POST" action="{{ route('admin.logout') }}" data-confirm="Sign out of the admin?">@csrf
            <button class="shell-link shell-signout" type="submit" title="Sign out"><span class="shell-icon">&#10162;</span><span class="shell-label">Sign out</span></button>
        </form>
    </div>
</aside>

<header class="shell-topbar">
    <button type="button" class="shell-burger" data-shell="open" aria-label="Open menu">&#9776;</button>
    <strong>@yield('title', 'Admin')</strong>
</header>

<main class="shell-main">
    <div class="content">
        @if ($helpAnchor)<div class="help-bar"><a class="help-link" href="{{ route('admin.manual') }}#{{ $helpAnchor }}" target="_blank">&#63; How to use this screen</a></div>@endif
        @if (session('success'))<div class="agui-alert agui-alert-success">&#10003; {{ session('success') }}</div>@endif
        @if (session('error'))<div class="agui-alert agui-alert-danger">{{ session('error') }}</div>@endif
        @yield('content')
    </div>
</main>

<nav class="shell-bottom-nav" aria-label="Quick">
    @foreach ($bottomNav as [$label, $route, $icon])
        <a href="{{ route($route) }}" class="{{ $active($route) ? 'is-active' : '' }}"><span>{!! $icon !!}</span>{{ $label }}</a>
    @endforeach
</nav>

<script>
(function () {
    var h = document.documentElement;
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-shell]'); if (!b) return;
        var a = b.getAttribute('data-shell');
        if (a === 'open') h.classList.add('sidebar-open');
        if (a === 'close') h.classList.remove('sidebar-open');
        if (a === 'collapse') { h.classList.toggle('sidebar-collapsed'); try { localStorage.setItem('ag-collapsed', h.classList.contains('sidebar-collapsed') ? '1' : '0'); } catch (x) {} }
        if (a === 'theme') {
            var dark = h.classList.contains('dark-mode') || (!h.classList.contains('light-mode') && matchMedia('(prefers-color-scheme: dark)').matches);
            h.classList.remove('dark-mode', 'light-mode'); var n = dark ? 'light-mode' : 'dark-mode'; h.classList.add(n);
            try { localStorage.setItem('ag-theme', n); } catch (x) {}
        }
    });
    // Any form with data-confirm asks first (sign out, turn off two-step, ...).
    document.addEventListener('submit', function (e) {
        var m = e.target.getAttribute && e.target.getAttribute('data-confirm');
        if (m && !window.confirm(m)) e.preventDefault();
    });
    var s = document.getElementById('navSearch'), empty = document.getElementById('navEmpty');
    if (s) s.addEventListener('input', function () {
        var q = this.value.trim().toLowerCase(), any = false;
        document.querySelectorAll('#nav [data-label]').forEach(function (l) { var hit = !q || l.dataset.label.indexOf(q) !== -1; l.hidden = !hit; if (hit) any = true; });
        document.querySelectorAll('#nav [data-group]').forEach(function (g) { g.hidden = !g.querySelector('[data-label]:not([hidden])'); });
        empty.hidden = any;
        document.getElementById('nav').classList.toggle('is-searching', q !== '');
    });
})();
</script>
<script src="{{ asset('js/fold.js') }}?v={{ filemtime(public_path('js/fold.js')) }}"></script>
<script src="{{ asset('js/password-toggle.js') }}?v={{ filemtime(public_path('js/password-toggle.js')) }}" defer></script>
</body>
</html>
