<?php

namespace App\Support;

class Modules
{
    /** All module definitions from config/modules.php. */
    public static function all(): array
    {
        return config('modules', []);
    }

    public static function get(string $key): ?array
    {
        return static::all()[$key] ?? null;
    }

    /** Is a module present AND switched on? */
    public static function enabled(string $key): bool
    {
        $m = static::get($key);
        return $m !== null && ($m['enabled'] ?? false) === true;
    }

    /** Keys of every enabled module. */
    public static function enabledKeys(): array
    {
        return array_keys(array_filter(static::all(), fn ($m) => ($m['enabled'] ?? false) === true));
    }

    /** Route files to load for enabled modules (absolute paths that exist). */
    public static function routeFiles(): array
    {
        $files = [];
        foreach (static::all() as $m) {
            if (($m['enabled'] ?? false) && ! empty($m['routes'])) {
                $path = base_path($m['routes']);
                if (is_file($path)) {
                    $files[] = $path;
                }
            }
        }
        return $files;
    }

    /** The home_sections.php section key owned by a module, if any. */
    public static function homeSection(string $key): ?string
    {
        return static::get($key)['home_section'] ?? null;
    }
}
