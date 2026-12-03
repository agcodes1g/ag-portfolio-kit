@php
    // $src = HomeSource (main site) or PageSource (sub-portfolio page). Layout is shared; content is not.
    $src = $src ?? app(\App\Support\HomeSource::class);
    $isPage = $src->isPage();
    $siteName = $src->name();
    $metaDesc = $isPage ? '' : $src->value('meta_description');
    $favicon  = $src->image('favicon');
    $og       = $isPage ? null : $src->image('og_image');
    $inner    = $isPage ? ['style' => ''] : \App\Support\SectionAppearance::wrapper('inner_pages');
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $siteName)</title>
    @if ($isPage)
        {{-- Sub-portfolio pages are unlisted: keep them out of search engines and link previews. --}}
        <meta name="robots" content="noindex, nofollow, noarchive">
        <meta name="referrer" content="no-referrer">
    @else
        @if (\App\Support\AntiScrape::enabled())<meta name="robots" content="noai, noimageai">@endif
        @if ($metaDesc)<meta name="description" content="{{ $metaDesc }}">@endif
        <meta property="og:title" content="@yield('title', $siteName)">
        @if ($metaDesc)<meta property="og:description" content="{{ $metaDesc }}">@endif
        @if ($og)<meta property="og:image" content="{{ $og }}">@endif
    @endif
    @include('partials.favicons', ['favicon' => $favicon])
    {{-- Applied before first paint so there is no light/dark flash. Stored choice wins, else the OS preference. --}}
    <script>(function(){try{var t=localStorage.getItem('ag-site-theme');if(!t){t=matchMedia('(prefers-color-scheme: light)').matches?'light':'dark';}document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
    <link rel="stylesheet" href="{{ asset('css/brand.css') }}?v={{ filemtime(public_path('css/brand.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
</head>
<body class="site-body" style="{!! $inner['style'] !!}">
    @if (session('error'))<div class="site-flash site-flash-error">{{ session('error') }}</div>
    @elseif (session('success'))<div class="site-flash site-flash-success">{{ session('success') }}</div>@endif
    @if (\App\Support\SiteMode::isLocked() && auth()->check() && auth()->user()->is_admin)
        <div style="position:sticky;top:0;z-index:200;background:#b45309;color:#fff;text-align:center;padding:.45rem 1rem;font:600 14px system-ui,sans-serif;">
            {{ strtoupper(\App\Support\SiteMode::mode()) }} MODE: visitors only see the holding page; you see this because you are signed in.
            <a style="color:#fff;margin-left:.6rem;" href="{{ request()->fullUrlWithQuery(['visitor' => 1]) }}">See visitor view</a>
            <a style="color:#fff;margin-left:.6rem;" href="{{ route('admin.settings') }}">Change</a>
        </div>
    @endif
    @yield('content')
    {{-- Honeypot: invisible to people and screen readers, disallowed in robots.txt. A client that follows it is banned. --}}
    @if (! $isPage && \App\Support\AntiScrape::enabled())
        <a href="{{ route('trap') }}" rel="nofollow noindex" tabindex="-1" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;">Archive</a>
    @endif
    <script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
</body>
</html>
