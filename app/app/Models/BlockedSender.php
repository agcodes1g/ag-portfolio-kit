<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One blocked sender pattern for the public contact form (see App\Support\SenderBlocklist). */
class BlockedSender extends Model
{
    protected $fillable = ['pattern', 'note'];
}
