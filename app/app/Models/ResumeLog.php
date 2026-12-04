<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Audit trail of resume requests, e-mails, views and downloads. Written by code only. */
class ResumeLog extends Model
{
    protected $guarded = ['*'];

    protected $casts = ['expires_at' => 'datetime'];

    public const EVENTS = [
        'requested' => 'Asked for it',
        'emailed' => 'Link e-mailed',
        'email_failed' => 'E-mail failed',
        'downloaded' => 'Downloaded',
        'viewed' => 'Viewed',
        'blocked' => 'Blocked sender',
    ];

    public static function record(array $attributes): self
    {
        $log = new self;
        $log->forceFill($attributes)->save();

        return $log;
    }
}
