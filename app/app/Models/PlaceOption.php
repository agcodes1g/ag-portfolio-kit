<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlaceOption extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'space_identifier',
        'type',
        'accepts',
        'description',
        'is_system',
    ];

    protected $casts = [
        'is_system' => 'boolean',
    ];

    public function pageDisplays()
    {
        return $this->hasMany(PageDisplay::class);
    }

    // ── STATIC HELPERS ──────────────────────────────────────────────────────

    /**
     * Active rows for a slot in the current locale, falling back to the default
     * locale ('en') when the current locale has none. Shared by every helper
     * below so the locale rule lives in one place.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    private static function rows(string $identifier)
    {
        $slot = static::where('space_identifier', $identifier)->first();
        if (! $slot) return collect();

        $base    = $slot->pageDisplays()->where('status', 'active');
        $current = app()->getLocale();
        $default = config('locales.default', 'en');

        $rows = (clone $base)->where('locale', $current)->get();
        if ($rows->isEmpty() && $current !== $default) {
            $rows = (clone $base)->where('locale', $default)->get();
        }
        // Legacy rows written before locales existed have locale 'en' by default,
        // so the default-locale query above already covers them.
        return $rows;
    }

    /**
     * Get a Collection of active PageDisplay rows for a slot (current locale).
     * Use for: hero slides, services, repeating cards, etc.
     */
    public static function content(string $identifier)
    {
        return static::rows($identifier);
    }

    /**
     * Get the first active PageDisplay row for a slot (current locale).
     * Use for: logo, company name, single images, etc.
     */
    public static function single(string $identifier): ?PageDisplay
    {
        return static::rows($identifier)->first();
    }

    /**
     * Get the heading (text) value from the first active row of a slot.
     * Use for: company name, meta title, section headings, etc.
     */
    public static function value(string $identifier, string $fallback = ''): string
    {
        return static::single($identifier)?->heading ?? $fallback;
    }

    /**
     * Get the URL (details field) from the first active row of a slot.
     * Use for: social links, CTA buttons, nav links.
     */
    public static function link(string $identifier): ?string
    {
        return static::single($identifier)?->details;
    }

    /**
     * Get the full asset() URL for the image in the first active row of a slot.
     * Use for: logo, about image, og:image, etc.
     */
    public static function image(string $identifier): ?string
    {
        $path = static::single($identifier)?->image_name;
        return $path ? asset('storage/' . $path) : null;
    }

    /** Show/hide switch slot: true unless explicitly saved as "0". */
    public static function enabled(string $identifier, bool $default = true): bool
    {
        $row = static::single($identifier);
        return $row ? $row->heading !== '0' : $default;
    }

    /**
     * Get pipe-separated values from the details field as an array.
     * Use for: trust band, CTA checklist, feature lists.
     */
    public static function pipeList(string $identifier): array
    {
        $details = static::single($identifier)?->details;
        if (! $details) return [];

        $decoded = json_decode($details, true);
        if (is_array($decoded)) return $decoded;

        return array_values(array_filter(array_map('trim', explode('|', $details))));
    }
}
