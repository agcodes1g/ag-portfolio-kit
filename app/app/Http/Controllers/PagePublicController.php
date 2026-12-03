<?php

namespace App\Http\Controllers;

use App\Models\PortfolioPage;
use App\Support\PageSource;

/**
 * Public view of a sub-portfolio page. Unlisted by design: never linked from the main site, never in a sitemap,
 * and told not to be indexed. Anyone with the exact link can open it while it is published and not expired; admins can preview drafts.
 */
class PagePublicController extends Controller
{
    public function show(string $slug)
    {
        $page = PortfolioPage::where('slug', $slug)->firstOrFail();

        // Visitors only ever see a published, unexpired page. A signed-in admin can also preview drafts and expired pages.
        $isLive = PortfolioPage::live()->whereKey($page->id)->exists();
        $preview = ! $isLive;
        abort_if($preview && ! (auth()->check() && auth()->user()->is_admin), 404);

        return response()
            ->view('public.page', ['page' => $page, 'src' => new PageSource($page), 'preview' => $preview])
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', $preview ? 'no-store, private' : 'no-cache, private'); // do not leak this page's address to sites it links to
    }
}
