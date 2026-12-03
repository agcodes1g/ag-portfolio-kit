<?php

namespace App\Support;

use App\Models\AppSetting;

/** Sign-in switches the owner controls from Admin -> Settings. */
class AdminAuth
{
    /** Is the "Forgot password?" flow available? Default OFF: nothing is reachable until the owner turns it on. */
    public static function resetEnabled(): bool
    {
        return AppSetting::get('auth.password_reset', '0') === '1';
    }

    public static function setResetEnabled(bool $on): void
    {
        AppSetting::set('auth.password_reset', $on ? '1' : '0');
    }

    public static function maxAdmins(): int
    {
        return (int) config('portfolio.max_admins', 3);
    }
}
