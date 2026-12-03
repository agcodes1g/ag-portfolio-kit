<?php

namespace App\Service;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cloudflare Turnstile verification.
 *
 * Failure policy (deliberate):
 *  - keys NOT configured          -> verify() returns true (fail OPEN: dev/test, fresh tenants are never locked out)
 *  - keys set, token empty/invalid -> false
 *  - Cloudflare unreachable        -> false (fail CLOSED, logged)
 * Always reads config(), never env(): env() returns null after config:cache.
 */
class TurnstileService
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function enabled(): bool
    {
        return filled(config('services.turnstile.site_key')) && filled(config('services.turnstile.secret_key'));
    }

    public function verify(string $token, string $ip = ''): bool
    {
        if (! $this->enabled()) {
            return true; // fail open when unconfigured (dev/test)
        }

        if (empty($token)) {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(5)->post(self::VERIFY_URL, [
                'secret' => config('services.turnstile.secret_key'),
                'response' => $token,
                'remoteip' => $ip,
            ]);

            return $response->successful() && $response->json('success') === true;
        } catch (\Throwable $e) {
            Log::error('Turnstile verification error: ' . $e->getMessage());

            return false;
        }
    }
}
