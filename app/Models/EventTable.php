<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventTable extends Model
{
    protected $fillable = ['client_event_id', 'name', 'seats'];

    protected function casts(): array
    {
        return ['seats' => 'integer'];
    }

    public function guests(): HasMany
    {
        return $this->hasMany(EventGuest::class);
    }
}
