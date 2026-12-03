<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Sign in') · {{ config('app.name') }}</title>
    @include('partials.favicons')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body class="login-body">
    <div class="login-card">
        <div class="shell-brand__mark" style="margin:0 auto 1rem;">AG</div>
        <h1>@yield('heading')</h1>
        @if (session('status'))<div class="agui-alert agui-alert-success">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="agui-alert agui-alert-danger">{{ $errors->first() }}</div>@endif
        @yield('body')
    </div>
<script src="{{ asset('js/password-toggle.js') }}?v={{ filemtime(public_path('js/password-toggle.js')) }}" defer></script>
</body>
</html>
