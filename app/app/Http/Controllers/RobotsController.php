<?php

namespace App\Http\Controllers;

use App\Support\AntiScrape;
use App\Support\SiteMode;

/** Dynamic robots.txt (replaces the static file, so it can follow the Site mode and Anti-scraping switches). */
class RobotsController extends Controller
{
    public function show()
    {
        $lines = [];

        if (SiteMode::isLocked()) {
            // Dev / Private lockdown: ask every crawler to stay out entirely.
            $lines = ['User-agent: *', 'Disallow: /'];
        } else {
            if (AntiScrape::enabled()) {
                foreach (AntiScrape::AI_BOTS as $bot) {
                    array_push($lines, "User-agent: {$bot}", 'Disallow: /', '');
                }
            }
            array_push($lines, 'User-agent: *', 'Disallow: /admin', 'Disallow: /p/', 'Disallow: /trap/');
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }
}
