<?php

namespace App\Http\Middleware;

use App\Support\HomeSections;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks a public feature's own pages (not just its home-page section) behind
 * the same Admin → Home Page Content on/off switch that controls whether it
 * shows on the home page — so turning a section off there also stops direct
 * navigation to it (e.g. a bookmarked or guessed URL), rather than merely
 * hiding it from the home page and nav.
 *
 *   ->middleware('section.enabled:gallery')
 *   ->middleware('section.enabled:products_module')
 *
 * The section key must match a key in config/home_sections.php.
 */
class EnsureSectionEnabled
{
    public function handle(Request $request, Closure $next, string $section): Response
    {
        if (! HomeSections::active($section)) {
            $label = HomeSections::get($section)['label'] ?? 'This section';
            return redirect()->route('home')->with('error', "{$label} is currently unavailable.");
        }

        return $next($request);
    }
}
