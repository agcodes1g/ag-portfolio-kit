<?php

namespace App\Http\Middleware;

use App\Support\AntiScrape;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Anti-scraping gate (see Support\AntiScrape). Skips the admin area and robots.txt, never blocks a signed-in admin.
 * Blocks banned IPs and known scraper / AI-crawler user agents with a bare 403, and tags public pages noai.
 */
class BlockScrapers
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! AntiScrape::enabled() || $request->is('admin', 'admin/*', 'robots.txt')) {
            return $next($request);
        }

        $user = $request->user();
        if (! ($user && $user->is_admin) && (AntiScrape::isBanned($request->ip()) || AntiScrape::badAgent($request->userAgent()))) {
            return response('Forbidden', 403)->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex');
        }

        $response = $next($request);
        if (! $response->headers->has('X-Robots-Tag')) {
            $response->headers->set('X-Robots-Tag', 'noai, noimageai'); // do not use this content to train AI
        }

        return $response;
    }
}
