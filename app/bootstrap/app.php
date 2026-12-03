<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Behind the nginx proxy (local) and cPanel proxy (live): trust X-Forwarded-* so https URLs are right.
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
            'section.enabled' => \App\Http\Middleware\EnsureSectionEnabled::class,
        ]);
        // Unauthenticated users hitting any auth-guarded route go to the admin login.
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        // Dev / Private lockdown. In the web group so the session (signed-in admin) is available.
        $middleware->web(prepend: [\App\Http\Middleware\ForceHttpsUrls::class], append: [\App\Http\Middleware\BlockScrapers::class, \App\Http\Middleware\EnforceSiteMode::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
