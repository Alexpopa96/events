<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Someone the owner organises the event with, invited by email. */
class EventMember extends Model
{
    protected $fillable = ['client_event_id', 'email', 'user_id', 'accepted_at'];

    protected function casts(): array
    {
        return ['accepted_at' => 'datetime'];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(ClientEvent::class, 'client_event_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
