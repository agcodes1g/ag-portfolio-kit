<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminAuth;
use App\Support\AntiScrape;
use App\Support\Ai;
use App\Support\SiteMode;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function show()
    {
        return view('admin.settings', ['aiEnabled' => Ai::enabled(), 'aiMode' => Ai::mode(), 'resetEnabled' => AdminAuth::resetEnabled(), 'siteMode' => SiteMode::mode(), 'scrapeEnabled' => AntiScrape::enabled()]);
    }

    public function updateAi(Request $request)
    {
        $data = $request->validate(['ai_mode' => ['required', 'in:review,direct']]);
        Ai::set($request->boolean('ai_enabled'), $data['ai_mode']);

        return back()->with('success', $request->boolean('ai_enabled') ? 'AI features are ON ('.$data['ai_mode'].' mode).' : 'AI features are OFF.');
    }

    public function updateSiteMode(Request $request)
    {
        $data = $request->validate([
            'site_mode' => ['required', 'in:public,dev,private'],
            'holding_title' => ['nullable', 'string', 'max:80'],
            'holding_message' => ['nullable', 'string', 'max:300'],
        ]);
        SiteMode::set($data['site_mode'], $data['holding_title'] ?? null, $data['holding_message'] ?? null);

        return back()->with('success', match ($data['site_mode']) {
            'public' => 'Site is PUBLIC: visitors see the normal portfolio.',
            'dev' => 'DEV MODE is on: visitors only see the "under development" page. You (signed in) still see the real site.',
            default => 'PRIVATE MODE is on: visitors only see the holding page. You (signed in) still see the real site.',
        });
    }

    public function updateAntiScrape(Request $request)
    {
        AntiScrape::setEnabled($request->boolean('scrape_enabled'));

        return back()->with('success', $request->boolean('scrape_enabled')
            ? 'Anti-scraping is ON.'
            : 'Anti-scraping is OFF: no rate limit, no bot blocking, contact details shown normally.');
    }

    public function updateSignIn(Request $request)
    {
        AdminAuth::setResetEnabled($request->boolean('password_reset'));

        return back()->with('success', $request->boolean('password_reset')
            ? 'Password reset is ON: the "Forgot password?" link now shows on the sign-in page.'
            : 'Password reset is OFF: the link is hidden and its pages return Not Found.');
    }
}
