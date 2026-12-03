<?php

namespace App\Providers;

use App\Support\AntiScrape;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Anti-scraping: per-IP page-view cap on the public pages (a person never gets near it). Off = no limit.
        RateLimiter::for('public-pages', fn (Request $request) => AntiScrape::enabled()
            ? Limit::perMinute(60)->by($request->ip())
            : Limit::none());
    }
}
