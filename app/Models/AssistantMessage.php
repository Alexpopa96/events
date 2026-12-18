<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One line of a client's chat with the planning assistant. */
class AssistantMessage extends Model
{
    public const USER = 'user';

    public const ASSISTANT = 'assistant';

    protected $fillable = ['user_id', 'client_event_id', 'role', 'content', 'cards', 'hidden_at'];

    protected function casts(): array
    {
        return ['cards' => 'array', 'hidden_at' => 'datetime'];
    }
}
