<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** A model of invitation sold in the shop. */
class InvitationDesign extends Model
{
    protected $fillable = ['name', 'event_type', 'theme', 'price', 'description', 'colors', 'font', 'image_path', 'is_active', 'position'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'colors' => 'array', 'is_active' => 'boolean', 'position' => 'integer'];
    }

    protected static function booted(): void
    {
        // The slug is in shared links, so renaming a design keeps it.
        static::creating(function (self $design) {
            $base = Str::slug($design->name) ?: 'model';
            $slug = $base;

            for ($i = 2; self::where('slug', $slug)->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }

            $design->slug = $slug;
        });
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(InvitationOrder::class);
    }

    public function isFree(): bool
    {
        return (float) $this->price === 0.0;
    }

    /** What the pages need to draw and sell it. */
    public function card(): array
    {
        return [
            ...$this->only(['id', 'name', 'slug', 'event_type', 'theme', 'colors', 'font', 'description']),
            'price' => (float) $this->price,
            'image_url' => $this->image_path ? Storage::disk('public')->url($this->image_path) : null,
        ];
    }
}
