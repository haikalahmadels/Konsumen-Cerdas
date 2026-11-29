<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'total_items', 'correct_count', 'started_at', 'finished_at'])]
class ReviewAttempt extends Model
{
    protected static function booted(): void
    {
        static::creating(fn (ReviewAttempt $a) => $a->uuid ??= (string) Str::uuid());
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'finished_at' => 'datetime', 'total_items' => 'integer', 'correct_count' => 'integer'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReviewAttemptItem::class)->orderBy('position');
    }
}
