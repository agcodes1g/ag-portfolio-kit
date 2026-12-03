<?php

namespace App\Support;

/**
 * Minimal RFC 6238 TOTP (SHA-1, 6 digits, 30 s) so two-step sign-in needs no extra package and no outside service.
 * Works with Google Authenticator, Microsoft Authenticator, Authy, 1Password, Bitwarden and similar apps.
 */
class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function generateSecret(int $bytes = 20): string
    {
        return self::base32Encode(random_bytes($bytes));
    }

    /** Counter step for a timestamp. */
    public static function step(?int $time = null): int
    {
        return intdiv($time ?? time(), 30);
    }

    public static function code(string $secret, int $step): string
    {
        $key = self::base32Decode($secret);
        $hash = hash_hmac('sha1', pack('N2', 0, $step), $key, true);
        $o = ord($hash[19]) & 0x0F;
        $n = ((ord($hash[$o]) & 0x7F) << 24) | ((ord($hash[$o + 1]) & 0xFF) << 16) | ((ord($hash[$o + 2]) & 0xFF) << 8) | (ord($hash[$o + 3]) & 0xFF);

        return str_pad((string) ($n % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Returns the matched step (so the caller can store it and refuse a replay) or null.
     * Accepts one step either side of now to tolerate clock drift.
     */
    public static function verify(string $secret, string $input, ?int $afterStep = null, ?int $time = null): ?int
    {
        $input = preg_replace('/\s+/', '', $input);
        if (! preg_match('/^\d{6}$/', $input)) {
            return null;
        }
        $now = self::step($time);
        for ($s = $now - 1; $s <= $now + 1; $s++) {
            if (($afterStep === null || $s > $afterStep) && hash_equals(self::code($secret, $s), $input)) {
                return $s;
            }
        }

        return null;
    }

    public static function uri(string $secret, string $account, string $issuer): string
    {
        return 'otpauth://totp/'.rawurlencode($issuer.':'.$account).'?secret='.$secret.'&issuer='.rawurlencode($issuer).'&algorithm=SHA1&digits=6&period=30';
    }

    /** 8 one-time recovery codes like "ab12-cd34". Returns [plain list, hashed list]. */
    public static function recoveryCodes(int $count = 8): array
    {
        $plain = [];
        for ($i = 0; $i < $count; $i++) {
            $plain[] = strtolower(bin2hex(random_bytes(2)).'-'.bin2hex(random_bytes(2)));
        }

        return [$plain, array_map(fn ($c) => hash('sha256', $c), $plain)];
    }

    public static function base32Encode(string $bin): string
    {
        $bits = '';
        foreach (str_split($bin) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        }

        return $out;
    }

    public static function base32Decode(string $b32): string
    {
        $bits = '';
        foreach (str_split(strtoupper(preg_replace('/[^A-Z2-7]/i', '', $b32))) as $c) {
            $bits .= str_pad(decbin(strpos(self::ALPHABET, $c)), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }

        return $out;
    }
}
