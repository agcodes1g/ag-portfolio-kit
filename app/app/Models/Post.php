<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Post extends Model
{
    // status / published_at / ai_* are set by code paths, never from raw request input.
    protected $fillable = ['title', 'slug', 'excerpt', 'body', 'cover_image'];

    protected $casts = ['published_at' => 'datetime', 'ai_draft' => 'array'];

    public function topics(): BelongsToMany
    {
        return $this->belongsToMany(Topic::class);
    }

    /** Visible on the public site: published AND its publish date has arrived (allows scheduling). */
    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published')->where(fn ($w) => $w->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function html(): string
    {
        // Markdown with raw HTML stripped and unsafe links (javascript:) blocked.
        return (string) Str::markdown((string) $this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    public function coverUrl(): ?string
    {
        return $this->cover_image ? asset('storage/'.$this->cover_image) : null;
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'post';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
