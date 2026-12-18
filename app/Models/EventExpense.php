<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventExpense extends Model
{
    protected $fillable = ['client_event_id', 'title', 'category', 'vendor', 'amount', 'paid_amount', 'due_date', 'notes'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'paid_amount' => 'integer', 'due_date' => 'date'];
    }
}
