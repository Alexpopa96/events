<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DatePromotionView extends Model
{
    public $timestamps = false;

    protected $fillable = ['date_promotion_id', 'visitor', 'impressions', 'contacted_at'];

    protected function casts(): array
    {
        return ['contacted_at' => 'datetime'];
    }
}
