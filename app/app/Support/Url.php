<?php

namespace App\Support;

/** Allow-list for any URL typed into the admin before it is rendered as a link (blocks javascript:, data:, vbscript:...). */
class Url
{
    public static function safe(?string $url, array $schemes = ['http', 'https', 'mailto', 'tel']): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }
        // Internal anchors and root-relative paths are fine ("#contact", "/blog").
        if (preg_match('~^(#[\w-]*|/(?!/)[^\s]*)$~', $url)) {
            return $url;
        }
        if (preg_match('~^([a-z][a-z0-9+.-]*):~i', $url, $m) && in_array(strtolower($m[1]), $schemes, true)) {
            return $url;
        }

        return null;
    }

    /** Is this an external http(s) link (open in new tab with noopener)? */
    public static function external(?string $url): bool
    {
        return (bool) preg_match('~^https?://~i', (string) $url);
    }
}
