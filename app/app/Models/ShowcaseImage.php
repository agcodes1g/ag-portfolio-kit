<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShowcaseImage extends Model
{
    protected $fillable = ['path', 'alt', 'sort_order'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(ShowcaseItem::class, 'showcase_item_id');
    }

    public function url(): string
    {
        return asset('storage/'.$this->path);
    }
}
