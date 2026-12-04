<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** One uploaded resume version. The file lives on the private disk; is_live and the file fields are set by code only. */
class Resume extends Model
{
    protected $fillable = ['title', 'tags', 'note'];

    protected $casts = ['is_live' => 'boolean'];

    protected static function booted(): void
    {
        static::deleted(fn (Resume $r) => Storage::disk('local')->delete($r->file_path));
    }

    public static function live(): ?self
    {
        return static::where('is_live', true)->first();
    }

    /** File name a visitor receives: made from the title, never from what was uploaded. */
    public function downloadName(): string
    {
        return (Str::slug($this->title) ?: 'resume').'.pdf';
    }
}
