<?php

namespace App\Support;

use App\Models\AppSetting;
use App\Models\Resume;
use App\Models\ResumeLog;

/** Settings and shared rules for the resume button (Admin -> Resumes). */
class Resumes
{
    public const MODES = [
        'download' => 'Download straight away',
        'view' => 'View only (read in the browser, no download button)',
        'email' => 'Send a link to their e-mail',
    ];

    public const RETENTION = [0 => 'Keep until I delete them', 1 => '1 month', 3 => '3 months', 6 => '6 months', 12 => '12 months', 24 => '24 months'];

    public const BUTTON = ['download' => 'Download resume', 'view' => 'View resume', 'email' => 'Email me the resume'];

    public static function mode(): string
    {
        $mode = AppSetting::get('resume.action', 'download');

        return isset(self::MODES[$mode]) ? $mode : 'download';
    }

    /** How long an e-mailed link works. */
    public static function linkHours(): int
    {
        return max(1, min(720, (int) AppSetting::get('resume.link_hours', 48)));
    }

    /** Requests allowed per day, counted per visitor address and per e-mail address. */
    public static function dailyLimit(): int
    {
        return max(1, min(50, (int) AppSetting::get('resume.daily_limit', 5)));
    }

    public static function retentionMonths(): int
    {
        $m = (int) AppSetting::get('resume.retention_months', 12);

        return isset(self::RETENTION[$m]) ? $m : 12;
    }

    public static function checkDomain(): bool
    {
        return AppSetting::get('resume.check_domain', '1') === '1';
    }

    /** The version offered by this site or page: a page may name its own, otherwise the live one. */
    public static function offered(HomeSource $src): ?Resume
    {
        if ($src instanceof PageSource && $src->page()->resume_id) {
            return Resume::find($src->page()->resume_id);
        }

        return Resume::live();
    }

    /** Remove log entries older than the chosen keeping time. Runs when the log is used: no scheduler needed. */
    public static function prune(): void
    {
        if ($months = self::retentionMonths()) {
            ResumeLog::where('created_at', '<', now()->subMonths($months))->delete();
        }
    }
}
