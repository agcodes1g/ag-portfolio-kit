<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * When APP_URL is https, every generated address (form actions, redirects, assets, route()) is https, whatever the
 * proxy reports. Behind Cloudflare "Flexible" SSL the origin receives X-Forwarded-Proto: http even though the visitor is
 * on https; without this the login form posted to http:// and the browser (and our form-action CSP) refused or bounced it.
 * Local development (APP_URL http) is unaffected.
 */
class ForceHttpsUrls
{
    public function handle(Request $request, Closure $next): Response
    {
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');

            // forceScheme() does not change the request's own address, which Laravel saves as the page to return to after
            // sign-in. Left as http://, the form-action CSP blocks that redirect and sign-in appears to do nothing.
            $request->server->set('HTTPS', 'on');
            $request->headers->set('X-Forwarded-Proto', 'https');
            $request->headers->remove('X-Forwarded-Port');
        }

        return $next($request);
    }
}
