<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventTask extends Model
{
    protected $fillable = ['client_event_id', 'key', 'title', 'category_slug', 'months_before', 'due_date', 'done_at'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'done_at' => 'datetime', 'months_before' => 'integer'];
    }
}
