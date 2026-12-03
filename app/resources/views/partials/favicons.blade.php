{{-- Site icons (AG mark). favicon.ico + apple-touch-icon.png live in public/ (browsers also request them there by name);
     the PNG sizes are in public/favicons/. $favicon, when passed, is an icon uploaded in Admin -> Home Page Content and overrides these. --}}
@php
    $iv = fn (string $p) => asset($p).'?v='.@filemtime(public_path($p));
@endphp
@if (! empty($favicon))
    <link rel="icon" href="{{ $favicon }}">
@else
    <link rel="icon" href="{{ $iv('favicon.ico') }}" sizes="48x48">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ $iv('favicons/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ $iv('favicons/favicon-16x16.png') }}">
@endif
<link rel="apple-touch-icon" sizes="180x180" href="{{ $iv('apple-touch-icon.png') }}">
