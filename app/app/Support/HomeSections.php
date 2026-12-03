<?php

namespace App\Support;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Cache;

/**
 * Reads config/home_sections.php together with the per-section on/off and
 * layout-variant choices stored in app_settings, and exposes them to
 * home.blade.php, the section views, and the Home Page Content admin screen.
 *
 * Settings keys:  section.{key}.active      ('1' | '0')
 *                 section.{key}.variant     (variant key)
 *                 section.{key}.pinned_open ('1' | '0') — admin UI only, see
 *                 isPinnedOpen()/setPinnedOpen(): purely whether a section's
 *                 content editor defaults open on the Home Page Content
 *                 screen, zero effect on the public site.
 */
class HomeSections
{
    private const CACHE_KEY = 'home_sections_state';
    private const CACHE_TTL = 60;

    /** Raw section definitions from config, in page order. */
    public static function all(): array
    {
        return config('home_sections.sections', []);
    }

    public static function get(string $key): ?array
    {
        return static::all()[$key] ?? null;
    }

    /** Sections in page order, each merged with its live state (active, variant). */
    public static function ordered(): array
    {
        $state = static::state();
        $out = [];
        foreach (static::all() as $key => $section) {
            // Skip a section owned by a module that is disabled or removed.
            if (! empty($section['module']) && ! \App\Support\Modules::enabled($section['module'])) {
                continue;
            }
            $out[$key] = $section + [
                'key'     => $key,
                'active'  => $state[$key]['active'] ?? ($section['default'] ?? true),
                'variant' => $state[$key]['variant'] ?? array_key_first($section['variants'] ?? []) ?? null,
            ];
        }
        return $out;
    }

    public static function active(string $key): bool
    {
        $section = static::get($key);
        if (! $section) {
            return false;
        }
        if (! empty($section['module']) && ! \App\Support\Modules::enabled($section['module'])) {
            return false;
        }
        if (($section['toggleable'] ?? true) === false) {
            return true;
        }
        return (bool) (static::state()[$key]['active'] ?? ($section['default'] ?? true));
    }

    public static function variant(string $key): ?string
    {
        $section = static::get($key);
        if (! $section || empty($section['variants'])) {
            return null;
        }
        return static::state()[$key]['variant'] ?? array_key_first($section['variants']);
    }

    /** All slot keys declared anywhere in the config (sections + extras). */
    public static function slotKeys(): array
    {
        $keys = [];
        foreach (static::all() as $section) {
            $keys = array_merge($keys, array_keys($section['slots'] ?? []));
        }
        $keys = array_merge($keys, array_keys(config('home_sections.extra_slots', [])));
        return array_values(array_unique($keys));
    }

    public static function setActive(string $key, bool $active): void
    {
        AppSetting::set("section.{$key}.active", $active ? '1' : '0');
        static::flush();
    }

    public static function setVariant(string $key, string $variant): void
    {
        AppSetting::set("section.{$key}.variant", $variant);
        static::flush();
    }

    /** Whether this section's content editor should default open — admin UI
     *  convenience only, remembers where the admin was last working. */
    public static function isPinnedOpen(string $key): bool
    {
        return (bool) (static::state()[$key]['pinned_open'] ?? false);
    }

    public static function setPinnedOpen(string $key, bool $open): void
    {
        AppSetting::set("section.{$key}.pinned_open", $open ? '1' : '0');
        static::flush();
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** [key => ['active' => bool, 'variant' => string|null]] from app_settings, cached. */
    private static function state(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            $rows = AppSetting::query()
                ->where('key', 'like', 'section.%')
                ->pluck('value', 'key');

            $state = [];
            foreach ($rows as $key => $value) {
                // section.{name}.{attr}
                $parts = explode('.', $key, 3);
                if (count($parts) !== 3) {
                    continue;
                }
                [, $name, $attr] = $parts;
                if ($attr === 'active') {
                    $state[$name]['active'] = $value === '1';
                } elseif ($attr === 'variant') {
                    $state[$name]['variant'] = $value;
                } elseif ($attr === 'pinned_open') {
                    $state[$name]['pinned_open'] = $value === '1';
                }
            }
            return $state;
        });
    }
}
