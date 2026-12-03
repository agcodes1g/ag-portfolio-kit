<?php

namespace App\Support;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Cache;

/**
 * Anti-scraping layer (Admin -> Settings -> Anti-scraping). It raises the cost for scrapers; it cannot make public
 * content impossible to copy. Layers: per-IP page rate limit, scraper/AI user-agent block, robots.txt + noai tags,
 * a honeypot trap that bans blind crawlers, and contact details that are not in the page source as plain text.
 * One master switch (setting scrape.enabled, default ON).
 */
class AntiScrape
{
    /** Crawlers that train or feed AI products. Listed in robots.txt (a polite request) and blocked by user agent. */
    public const AI_BOTS = [
        'GPTBot', 'ChatGPT-User', 'OAI-SearchBot', 'CCBot', 'ClaudeBot', 'Claude-Web', 'anthropic-ai', 'Google-Extended',
        'PerplexityBot', 'Bytespider', 'Amazonbot', 'cohere-ai', 'Diffbot', 'Applebot-Extended', 'meta-externalagent',
        'Omgilibot', 'ImagesiftBot', 'Timpibot', 'VelenPublicWebCrawler',
    ];

    /** Generic scraping tools and SEO harvesters, blocked by user agent (case-insensitive substring). Search engines are NOT here. */
    public const SCRAPER_AGENTS = [
        'scrapy', 'python-requests', 'python-urllib', 'aiohttp', 'httpx', 'go-http-client', 'libwww-perl', 'okhttp',
        'java/', 'curl/', 'wget/', 'httrack', 'node-fetch', 'axios', 'headlesschrome', 'phantomjs', 'puppeteer',
        'playwright', 'semrushbot', 'ahrefsbot', 'mj12bot', 'dotbot', 'dataforseo', 'petalbot', 'blexbot', 'serpstatbot',
        'zoominfobot', 'megaindex', 'seekport', 'screaming frog',
    ];

    public const BAN_SECONDS = 86400;

    public static function enabled(): bool
    {
        return AppSetting::get('scrape.enabled', '1') === '1';
    }

    public static function setEnabled(bool $on): void
    {
        AppSetting::set('scrape.enabled', $on ? '1' : '0');
    }

    public static function badAgent(?string $userAgent): bool
    {
        $ua = strtolower((string) $userAgent);
        if ($ua === '') {
            return false; // empty agents are allowed (uptime monitors, some privacy tools); rate limiting still applies
        }
        foreach (array_merge(self::AI_BOTS, self::SCRAPER_AGENTS) as $needle) {
            if (str_contains($ua, strtolower($needle))) {
                return true;
            }
        }

        return false;
    }

    public static function isBanned(?string $ip): bool
    {
        return $ip && Cache::has('scrape-ban:'.$ip);
    }

    public static function ban(?string $ip): void
    {
        if ($ip) {
            Cache::put('scrape-ban:'.$ip, 1, self::BAN_SECONDS);
        }
    }

    /** Contact links worth hiding from harvesters: mail and phone. */
    public static function shouldShield(string $href): bool
    {
        return self::enabled() && (str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:'));
    }

    /** UTF-8 safe payload decoded by public/js/site.js into the real link + label. */
    public static function pack(string $href, string $label): string
    {
        return base64_encode(json_encode(['h' => $href, 'l' => $label], JSON_UNESCAPED_UNICODE));
    }
}
