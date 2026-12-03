<?php

namespace App\Support;

use App\Models\AppSetting;

/**
 * Master visibility switch for the whole public site (Admin -> Settings -> Site visibility).
 *
 *   public   the normal portfolio; everything is reachable.
 *   dev      LOCKDOWN: visitors see only the "under development" holding page (gears + heartbeat).
 *   private  LOCKDOWN: visitors see only the "back soon" holding page.
 *
 * In dev/private nothing else is reachable for visitors, bots included: home, apps, blog, contact form and every
 * other URL return the holding page (HTTP 503, noindex). Exceptions: /admin/* (so you can always sign in), signed-in
 * admins (they see the real site with a banner), and sub-portfolio pages that have "reachable while locked" ticked.
 */
class SiteMode
{
    public const MODES = ['public' => 'Public', 'dev' => 'Dev mode', 'private' => 'Private mode'];

    public static function mode(): string
    {
        $m = AppSetting::get('site.mode', 'public');

        return array_key_exists($m, self::MODES) ? $m : 'public';
    }

    public static function isLocked(): bool
    {
        return self::mode() !== 'public';
    }

    public static function set(string $mode, ?string $title, ?string $message): void
    {
        AppSetting::set('site.mode', array_key_exists($mode, self::MODES) ? $mode : 'public');
        AppSetting::set('site.holding_title', (string) $title);
        AppSetting::set('site.holding_message', (string) $message);
    }

    public static function title(string $mode): string
    {
        return (string) (AppSetting::get('site.holding_title') ?: ($mode === 'dev' ? 'Under development' : "We'll be back soon"));
    }

    public static function message(string $mode): string
    {
        return (string) (AppSetting::get('site.holding_message') ?: ($mode === 'dev'
            ? 'Something new is being built here. Please check back soon.'
            : 'This site is private for now. Please check back later.'));
    }
}
