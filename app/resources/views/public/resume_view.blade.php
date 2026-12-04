<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>{{ $resume->title }}</title>
    <style>
        body { margin:0; background:#1f2430; color:#e8eaf2; font:15px/1.5 system-ui,-apple-system,'Segoe UI',Roboto,sans-serif; }
        header { position:sticky; top:0; padding:.7rem 1rem; background:#141824; border-bottom:1px solid #2c3345; text-align:center; z-index:2; }
        main { max-width:900px; margin:0 auto; padding:1rem; user-select:none; }
        canvas { display:block; width:100%; height:auto; margin:0 0 1rem; background:#fff; box-shadow:0 8px 30px rgba(0,0,0,.35); }
        #status { text-align:center; padding:3rem 1rem; }
        @media print { body { display:none; } }
    </style>
</head>
<body oncontextmenu="return false">
    <header>{{ $resume->title }} &middot; view only</header>
    <main>
        <p id="status">Loading&hellip;</p>
        <div id="pages" data-file="{{ $fileUrl }}" data-lib="{{ asset('js/pdfjs') }}"></div>
    </main>
    <noscript><p style="text-align:center">Please allow JavaScript to read this document.</p></noscript>
    <script type="module" src="{{ asset('js/resume-view.js') }}?v={{ filemtime(public_path('js/resume-view.js')) }}"></script>
</body>
</html>
