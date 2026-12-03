<?php

return [
    // First admin account, created by `php artisan db:seed --class=AdminUserSeeder` (only if no admin exists).
    'admin_email'    => env('INITIAL_ADMIN_EMAIL'),
    'admin_password' => env('INITIAL_ADMIN_PASSWORD'),
    'admin_name'     => env('INITIAL_ADMIN_NAME', 'Site Owner'),

    // Optional second admin, created by the same seeder when both are set. Password blank = not created (no default passwords).
    'admin2_email'    => env('INITIAL_ADMIN2_EMAIL'),
    'admin2_password' => env('INITIAL_ADMIN2_PASSWORD'),

    // Hard limit on admin accounts (Admin -> Admin users).
    'max_admins' => 3,

    // Optional: email a copy of every new contact-form message here (needs working MAIL_* settings). Blank = off.
    'contact_notify_email' => env('CONTACT_NOTIFY_EMAIL'),

    // Fonts the admin can pick per section. System stacks only: no external font requests (privacy + CSP + speed).
    'fonts' => [
        'default' => ['label' => 'Site default',     'stack' => null],
        'sans'    => ['label' => 'Modern sans',      'stack' => "'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif"],
        'serif'   => ['label' => 'Elegant serif',    'stack' => "'Iowan Old Style', 'Palatino Linotype', Palatino, Georgia, serif"],
        'display' => ['label' => 'Bold display',     'stack' => "'Avenir Next', 'Segoe UI Semibold', 'Trebuchet MS', system-ui, sans-serif"],
        'rounded' => ['label' => 'Friendly rounded', 'stack' => "ui-rounded, 'SF Pro Rounded', 'Nunito', 'Segoe UI', system-ui, sans-serif"],
        'mono'    => ['label' => 'Code / monospace', 'stack' => "ui-monospace, 'SF Mono', 'Cascadia Code', Consolas, monospace"],
    ],

    // Background textures: pure CSS (no files, no external requests). 'css' must use single quotes only (printed inside style="").
    // The section's background colour (or the site background) shows through as the base.
    'textures' => [
        'grid'   => ['label' => 'Fine grid',   'size' => '40px 40px',
                     'css' => 'linear-gradient(rgba(255,255,255,.05) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.05) 1px,transparent 1px)'],
        'dots'   => ['label' => 'Dots',        'size' => '22px 22px',
                     'css' => 'radial-gradient(rgba(255,255,255,.14) 1.2px,transparent 1.2px)'],
        'lines'  => ['label' => 'Diagonal lines', 'size' => '14px 14px',
                     'css' => 'repeating-linear-gradient(45deg,rgba(255,255,255,.05) 0,rgba(255,255,255,.05) 1px,transparent 1px,transparent 14px)'],
        'noise'  => ['label' => 'Film grain',  'size' => '160px 160px',
                     'css' => "url('data:image/svg+xml;utf8,<svg xmlns=%27http://www.w3.org/2000/svg%27 width=%27160%27 height=%27160%27><filter id=%27n%27><feTurbulence type=%27fractalNoise%27 baseFrequency=%270.8%27 numOctaves=%273%27 stitchTiles=%27stitch%27/></filter><rect width=%27100%25%27 height=%27100%25%27 filter=%27url(%23n)%27 opacity=%270.35%27/></svg>')"],
        'mesh'   => ['label' => 'Soft gradient glow', 'size' => null,
                     'css' => 'radial-gradient(60% 50% at 15% 10%,rgba(201,162,39,.28),transparent 70%),radial-gradient(50% 50% at 90% 30%,rgba(34,211,238,.18),transparent 70%),radial-gradient(60% 60% at 50% 110%,rgba(124,92,255,.22),transparent 70%)'],
        'carbon' => ['label' => 'Carbon weave', 'size' => '12px 12px',
                     'css' => 'linear-gradient(45deg,rgba(255,255,255,.04) 25%,transparent 25%,transparent 75%,rgba(255,255,255,.04) 75%),linear-gradient(45deg,rgba(255,255,255,.04) 25%,transparent 25%,transparent 75%,rgba(255,255,255,.04) 75%)'],
    ],
];
