<?php

namespace App\Support;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Per-section background + text-colour + font overrides.
 * Home page: one JSON app_settings row ('home_section_appearance'). Sub-portfolio pages keep the same shape inside
 * their own JSON, and use the *FromEntry helpers below so both render identically.
 *
 * Entry shape: bg_mode (default|color|texture|image|video|animated), bg_color, bg_texture, bg_image_path,
 *              text_color, text_colors[role=>hex], font (key of config('portfolio.fonts')).
 */
class SectionAppearance
{
    private const SETTING_KEY = 'home_section_appearance';
    private const CACHE_KEY   = 'home_section_appearance_state';
    private const CACHE_TTL   = 60;

    public static function all(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            $decoded = json_decode(AppSetting::get(self::SETTING_KEY, '{}'), true);

            return is_array($decoded) ? $decoded : [];
        });
    }

    public static function entry(string $key): ?array
    {
        return static::all()[$key] ?? null;
    }

    public static function bgConfig(string $key): array
    {
        $entry = static::entry($key);

        return [
            'mode'       => $entry['bg_mode'] ?? 'default',
            'color'      => $entry['bg_color'] ?? null,
            'texture'    => $entry['bg_texture'] ?? null,
            'image_path' => $entry['bg_image_path'] ?? null,
        ];
    }

    public static function fontStack(string $key): ?string
    {
        return static::fontStackFromEntry(static::entry($key));
    }

    public static function wrapper(string $key): array
    {
        return static::wrapperFromEntry(static::entry($key));
    }

    public static function textColor(string $key, string $role, string $fallback): string
    {
        return static::textColorFromEntry(static::entry($key), $role, $fallback);
    }

    // ── pure helpers (shared with sub-portfolio pages) ───────────────────────────────────

    public static function fontStackFromEntry(?array $entry): ?string
    {
        $font = $entry['font'] ?? null;

        return $font ? config("portfolio.fonts.$font.stack") : null;
    }

    public static function textColorFromEntry(?array $entry, string $role, string $fallback): string
    {
        if ($entry === null) {
            return $fallback;
        }
        $overrides = $entry['text_colors'] ?? [];
        if (! empty($overrides[$role])) {
            return $overrides[$role];
        }

        return $entry['text_color'] ?? $fallback;
    }

    /**
     * Inline style (background + font) and optional media layer for a section.
     * The style is built ONLY from: a regex-validated hex colour, a texture key looked up in config (constant CSS),
     * a storage path, and a whitelisted font stack. Print it with {!! !!}: url('...') quotes must not be escaped.
     */
    public static function wrapperFromEntry(?array $entry): array
    {
        $mode = $entry['bg_mode'] ?? 'default';
        $color = $entry['bg_color'] ?? null;
        $path = $entry['bg_image_path'] ?? null;
        $url = $path ? Storage::url($path) : null;

        $style = '';
        if ($mode === 'color' && $color) {
            $style = 'background:'.$color.';';
        } elseif ($mode === 'texture' && ($tex = config('portfolio.textures.'.($entry['bg_texture'] ?? '')))) {
            $style = 'background-color:'.($color ?: 'var(--brand-bg)').';background-image:'.$tex['css'].';'.($tex['size'] ? 'background-size:'.$tex['size'].';' : '');
        } elseif ($mode === 'image' && $url) {
            $style = "background-image:linear-gradient(rgba(10,14,25,.45),rgba(10,14,25,.55)),url('".$url."');background-size:cover;background-position:center;";
        }
        if ($font = static::fontStackFromEntry($entry)) {
            $style .= 'font-family:'.$font.';';
        }

        $media = in_array($mode, ['video', 'animated'], true) && $url ? $url : null;
        $themed = $style !== '' && $mode !== 'default' || $media !== null;

        return ['style' => $style, 'mode' => $mode, 'media' => $media, 'themed' => $themed];
    }

    public static function set(string $key, array $config): void
    {
        $all = static::all();
        $config += ['bg_mode' => 'default'];
        $all[$key] = array_filter($config, fn ($v) => $v !== null);
        AppSetting::set(self::SETTING_KEY, json_encode($all));
        Cache::forget(self::CACHE_KEY);
    }
}
