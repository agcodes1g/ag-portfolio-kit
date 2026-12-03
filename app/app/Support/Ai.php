<?php

namespace App\Support;

use App\Models\AppSetting;

/**
 * Master controls for the (planned) AI posting/editing feature. Nothing calls an AI provider yet: this is the
 * gate every future AI code path MUST check first.
 *
 *   ai.enabled  '1' | '0'            MASTER SWITCH. Off (default) = no AI feature runs, no AI UI is shown.
 *   ai.mode     'review' | 'direct'  review (default): AI writes to the mirror columns (ai_draft) and waits for approval.
 *                                    direct: AI proposals are approved automatically (still logged, still revertible).
 */
class Ai
{
    public static function enabled(): bool
    {
        return AppSetting::get('ai.enabled', '0') === '1';
    }

    public static function mode(): string
    {
        return AppSetting::get('ai.mode', 'review') === 'direct' ? 'direct' : 'review';
    }

    /** True only when the master switch is on AND direct posting was chosen. */
    public static function postsDirectly(): bool
    {
        return static::enabled() && static::mode() === 'direct';
    }

    public static function set(bool $enabled, string $mode): void
    {
        AppSetting::set('ai.enabled', $enabled ? '1' : '0');
        AppSetting::set('ai.mode', $mode === 'direct' ? 'direct' : 'review');
    }
}
