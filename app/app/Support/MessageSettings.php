<?php

namespace App\Support;

use App\Models\AppSetting;
use App\Models\User;

/** Contact-message controls (Admin -> Message settings). */
class MessageSettings
{
    public const LIMIT_DEFAULT = 3;
    public const LIMIT_MIN = 3;
    public const LIMIT_MAX = 100;

    /** Master switch for emailing new messages. Each admin also has their own "email me" switch (off by default). */
    public static function emailEnabled(): bool
    {
        return AppSetting::get('contact.email_enabled', '1') === '1';
    }

    /** Messages one IP address may send in 24 hours. */
    public static function dailyLimit(): int
    {
        $n = (int) AppSetting::get('contact.daily_limit', (string) self::LIMIT_DEFAULT);

        return max(self::LIMIT_MIN, min(self::LIMIT_MAX, $n));
    }

    public static function save(bool $emailEnabled, int $dailyLimit): void
    {
        AppSetting::set('contact.email_enabled', $emailEnabled ? '1' : '0');
        AppSetting::set('contact.daily_limit', (string) $dailyLimit);
    }

    /** Admins with their switch on, plus the optional extra address from CONTACT_NOTIFY_EMAIL. */
    public static function recipients(): array
    {
        $list = User::where('is_admin', true)->where('notify_messages', true)->pluck('email')->all();
        if ($extra = config('portfolio.contact_notify_email')) {
            $list[] = $extra;
        }

        return array_values(array_unique(array_map('strtolower', $list)));
    }
}
