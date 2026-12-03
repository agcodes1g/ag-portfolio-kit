<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>{{ $title }}</title>
    {{-- Self-contained on purpose: no external files, no shared CSS, nothing that reveals the rest of the site. --}}
    <style>
        :root { color-scheme: dark light; --bg:#070a13; --ink:#eef1ff; --muted:#97a2c6; --line:rgba(255,255,255,.07); --accent:#d4a93a; --card:rgba(20,26,48,.72); }
        @media (prefers-color-scheme: light) { :root { --bg:#f3f5fb; --ink:#141a33; --muted:#5b6585; --line:rgba(20,30,70,.08); --accent:#b8860b; --card:rgba(255,255,255,.8); } }
        * { box-sizing:border-box; }
        html, body { height:100%; margin:0; }
        body { display:grid; place-items:center; padding:1.5rem; color:var(--ink); background:var(--bg); font:16px/1.6 system-ui,-apple-system,'Segoe UI',Roboto,sans-serif; overflow:hidden; }
        /* modern grid + soft glow */
        body::before { content:''; position:fixed; inset:0; background-image:linear-gradient(var(--line) 1px,transparent 1px),linear-gradient(90deg,var(--line) 1px,transparent 1px); background-size:44px 44px; -webkit-mask-image:radial-gradient(ellipse at center,#000 30%,transparent 78%); mask-image:radial-gradient(ellipse at center,#000 30%,transparent 78%); }
        body::after { content:''; position:fixed; width:60vmax; height:60vmax; left:50%; top:50%; transform:translate(-50%,-50%); background:radial-gradient(circle,color-mix(in srgb,var(--accent) 20%,transparent),transparent 62%); animation:breathe 6s ease-in-out infinite; pointer-events:none; }
        main { position:relative; z-index:1; width:min(560px,100%); text-align:center; padding:2.5rem 1.75rem; border:1px solid var(--line); border-radius:24px; background:var(--card); backdrop-filter:blur(14px); -webkit-backdrop-filter:blur(14px); box-shadow:0 30px 80px -30px rgba(0,0,0,.6); }
        h1 { margin:1.2rem 0 .6rem; font-size:clamp(1.7rem,5vw,2.4rem); line-height:1.15; font-family:'Iowan Old Style','Palatino Linotype',Georgia,serif; font-weight:600; }
        p.msg { margin:0 auto; max-width:40ch; color:var(--muted); }
        .badge { display:inline-flex; align-items:center; gap:.5rem; margin-top:1.5rem; padding:.35rem .9rem; border:1px solid var(--line); border-radius:999px; font-size:.78rem; letter-spacing:.08em; text-transform:uppercase; color:var(--muted); }
        .badge i { width:8px; height:8px; border-radius:50%; background:var(--accent); animation:beat 1.4s ease-in-out infinite; }
        svg { display:block; margin:0 auto; overflow:visible; }
        /* gears */
        .gears { width:200px; height:120px; }
        .g1 { transform-origin:70px 62px; animation:spin 9s linear infinite; }
        .g2 { transform-origin:134px 76px; animation:spin 9s linear infinite reverse; }
        .gear-t { fill:none; stroke:var(--accent); }
        .gear-r { fill:none; stroke:var(--accent); opacity:.55; }
        /* heartbeat */
        .ecg { width:100%; max-width:380px; height:70px; margin-top:.4rem; }
        .ecg .track { fill:none; stroke:var(--line); stroke-width:2; }
        .ecg .pulse { fill:none; stroke:var(--accent); stroke-width:2.5; stroke-linecap:round; stroke-linejoin:round; stroke-dasharray:180 820; animation:sweep 2.6s linear infinite; filter:drop-shadow(0 0 5px var(--accent)); }
        @keyframes spin { to { transform:rotate(360deg); } }
        @keyframes sweep { from { stroke-dashoffset:0; } to { stroke-dashoffset:-1000; } }
        @keyframes beat { 0%,100% { transform:scale(1); opacity:1; } 50% { transform:scale(1.6); opacity:.6; } }
        @keyframes breathe { 0%,100% { opacity:.7; } 50% { opacity:1; } }
        @media (prefers-reduced-motion: reduce) { * { animation:none !important; } }
    </style>
</head>
<body>
<main role="main">
    @if ($mode === 'dev')
        <svg class="gears" viewBox="0 0 200 120" aria-hidden="true">
            <g class="g1">
                <circle class="gear-t" cx="70" cy="62" r="34" pathLength="24" stroke-width="12" stroke-dasharray="1 1"/>
                <circle class="gear-r" cx="70" cy="62" r="28" stroke-width="3"/>
                <circle class="gear-r" cx="70" cy="62" r="9" stroke-width="3"/>
            </g>
            <g class="g2">
                <circle class="gear-t" cx="134" cy="76" r="24" pathLength="16" stroke-width="10" stroke-dasharray="1 1"/>
                <circle class="gear-r" cx="134" cy="76" r="19" stroke-width="3"/>
                <circle class="gear-r" cx="134" cy="76" r="6" stroke-width="3"/>
            </g>
        </svg>
        <svg class="ecg" viewBox="0 0 400 70" preserveAspectRatio="none" aria-hidden="true">
            <path class="track" pathLength="1000" d="M0 38 H120 L135 38 L145 10 L158 62 L170 24 L180 38 H400"/>
            <path class="pulse" pathLength="1000" d="M0 38 H120 L135 38 L145 10 L158 62 L170 24 L180 38 H400"/>
        </svg>
    @endif

    <h1>{{ $title }}</h1>
    <p class="msg">{{ $message }}</p>
    @if ($mode === 'dev')<span class="badge"><i></i>Work in progress</span>@endif
</main>
</body>
</html>
