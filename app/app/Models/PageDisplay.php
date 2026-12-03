<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PageDisplay extends Model
{
    use HasFactory;

    protected $fillable = [
        'heading',
        'image_name',
        'details',
        'status',
        'description',
        'place_option_id',
        'locale',
        'icon',
    ];

    public function placeOption()
    {
        return $this->belongsTo(PlaceOption::class);
    }
}
