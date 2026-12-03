<?php

namespace App\Support;

use App\Models\BlockedSender;

/**
 * Who may not use the public contact form. A pattern is matched against the sender's email:
 *
 *   someone@spam.com     that exact address
 *   @spam.com  /  spam.com   everyone at that domain (and its sub-domains)
 *   noreply@             that mailbox name at any domain
 *   *promo*@             * is a wildcard
 *
 * "+tags" are ignored (noreply+x@a.com is noreply@a.com).
 */
class SenderBlocklist
{
    /** Clean a typed or uploaded pattern; null when it is not usable (or would block practically everyone). */
    public static function normalize(string $raw): ?string
    {
        $p = strtolower(trim($raw));
        $p = ltrim($p, "'"); // CSV exports prefix a quote so spreadsheets do not run "@..." as a formula
        if ($p === '' || strlen($p) > 190) {
            return null;
        }
        if (! str_contains($p, '@')) {
            if (! str_contains($p, '.')) {
                return null;
            }
            $p = '@'.$p;
        }
        if (substr_count($p, '@') !== 1 || ! preg_match('/^[a-z0-9._%+\-*]*@[a-z0-9.\-*]*$/', $p)) {
            return null;
        }
        // At least 3 real characters, so "*@*" or "@" can never lock everybody out.
        if (strlen(str_replace(['*', '@', '.'], '', $p)) < 3) {
            return null;
        }

        return $p;
    }

    public static function matches(string $email, string $pattern): bool
    {
        $email = strtolower(trim($email));
        $at = strrpos($email, '@');
        if ($at === false) {
            return false;
        }
        $local = preg_replace('/\+.*$/', '', substr($email, 0, $at));
        $domain = substr($email, $at + 1);
        [$pLocal, $pDomain] = array_pad(explode('@', $pattern, 2), 2, '');

        $localOk = $pLocal === '' || self::like($pLocal, $local);
        $domainOk = $pDomain === '' || self::like($pDomain, $domain)
            || ($pLocal === '' && ! str_contains($pDomain, '*') && str_ends_with($domain, '.'.$pDomain));

        return $localOk && $domainOk;
    }

    public static function blocks(string $email): bool
    {
        foreach (BlockedSender::pluck('pattern') as $pattern) {
            if (self::matches($email, $pattern)) {
                return true;
            }
        }

        return false;
    }

    private static function like(string $pattern, string $value): bool
    {
        return (bool) preg_match('#^'.str_replace('\*', '.*', preg_quote($pattern, '#')).'$#', $value);
    }
}
