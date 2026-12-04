<?php

namespace App\Http\Middleware;

use App\Models\PortfolioPage;
use App\Models\ResumeLog;
use App\Support\SiteMode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lockdown for Dev / Private site mode (see Support\SiteMode). Runs in the web group (after the session starts) so it
 * can recognise a signed-in admin. In Public mode it does nothing at all.
 */
class EnforceSiteMode
{
    public function handle(Request $request, Closure $next): Response
    {
        $mode = SiteMode::mode();
        if ($mode === 'public') {
            return $next($request);
        }

        // The admin area stays open so the owner can always sign in and switch the site back.
        if ($request->is('admin', 'admin/*', 'robots.txt')) {
            return $next($request);
        }

        // Signed-in admins see the real site (with a banner). ?visitor=1 shows them what a visitor sees.
        $user = $request->user();
        if ($user && $user->is_admin && ! $request->boolean('visitor')) {
            return $next($request);
        }

        // A sub-portfolio page the owner explicitly marked "reachable while locked": that page only, published + unexpired.
        if ($request->isMethod('GET') && preg_match('#^p/([a-z0-9-]+)$#', $request->path(), $m)
            && PortfolioPage::live()->where('slug', $m[1])->where('bypass_lockdown', true)->exists()) {
            return $next($request);
        }

        // The resume button on such a page keeps working too (the request, and the links it creates).
        if ($this->isBypassResume($request)) {
            return $next($request);
        }

        return response()
            ->view('public.holding', [
                'mode' => $mode,
                'title' => SiteMode::title($mode),
                'message' => SiteMode::message($mode),
            ], 503)
            ->header('Retry-After', '3600')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'no-store, private');
    }

    private function isBypassResume(Request $request): bool
    {
        $slug = null;
        if ($request->isMethod('POST') && $request->path() === 'resume/request') {
            $slug = (string) $request->input('page', '');
        } elseif ($request->isMethod('GET') && preg_match('#^resume/(?:open|file)/([A-Za-z0-9]{48})$#', $request->path(), $m)) {
            $slug = (string) ResumeLog::where('token_hash', hash('sha256', $m[1]))->value('page');
        }

        return $slug && PortfolioPage::live()->where('slug', $slug)->where('bypass_lockdown', true)->exists();
    }
}
