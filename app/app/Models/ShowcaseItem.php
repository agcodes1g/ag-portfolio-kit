<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ShowcaseItem extends Model
{
    // status / ai_* are deliberately NOT mass-assignable: they are set by code paths, never by raw request input.
    protected $fillable = ['title', 'slug', 'summary', 'body', 'url', 'url_label', 'sort_order'];

    protected $casts = ['ai_draft' => 'array', 'show_link' => 'boolean'];

    public function images(): HasMany
    {
        return $this->hasMany(ShowcaseImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published');
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'app';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    /**
     * The URL for the public "visit" button, or null when it must not show: no valid link, this app's switch is off,
     * or the master switch (Home Page Content -> App Showcase -> "Show the visit buttons") is off.
     */
    public function linkUrl(): ?string
    {
        if (! ($this->show_link ?? true) || ! \App\Models\PlaceOption::enabled('showcase_show_links')) {
            return null;
        }

        return $this->safeUrl();
    }

    /** Only http(s) links are ever rendered. */
    public function safeUrl(): ?string
    {
        return $this->url && preg_match('#^https?://#i', $this->url) ? $this->url : null;
    }
}
