<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * An independent, unlisted sub-portfolio page (e.g. a tailored page for one job application).
 * status / show_home_link / ai_* / data are set by code paths only (not mass-assignable).
 */
class PortfolioPage extends Model
{
    protected $fillable = ['title', 'slug'];

    protected $casts = [
        'data' => 'array',
        'ai_draft' => 'array',
        'show_home_link' => 'boolean',
        'bypass_lockdown' => 'boolean',
        'expires_at' => 'datetime',
    ];

    /** Visible to the public: published and not expired. */
    public function scopeLive(Builder $q): Builder
    {
        return $q->where('status', 'published')->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function url(): string
    {
        return route('page.show', $this->slug);
    }

    /** Unguessable-by-default slug: readable words + a short random suffix. The owner can change it to anything unique. */
    public static function suggestSlug(string $title): string
    {
        return (Str::slug(Str::limit($title, 40, '')) ?: 'page').'-'.Str::lower(Str::random(5));
    }
}
