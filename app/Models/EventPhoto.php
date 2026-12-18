<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class EventPhoto extends Model
{
    protected $fillable = ['client_event_id', 'path', 'thumb_path', 'uploader_name'];

    protected static function booted(): void
    {
        static::deleted(fn (self $photo) => Storage::disk('local')->delete([$photo->path, $photo->thumb_path]));
    }
}
