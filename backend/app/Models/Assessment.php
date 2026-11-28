<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'platform_id', 'product_category_id', 'store_name', 'total_score', 'risk_level', 'is_overridden', 'is_seed'])]
class Assessment extends Model
{
    protected static function booted(): void
    {
        static::creating(fn (Assessment $a) => $a->uuid ??= (string) Str::uuid());
    }

    // Public URLs use the uuid so results cannot be guessed by sequential id.
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected function casts(): array
    {
        return ['total_score' => 'float', 'is_overridden' => 'boolean', 'is_seed' => 'boolean'];
    }

    public function answers(): HasMany
    {
        return $this->hasMany(AssessmentAnswer::class);
    }

    public function platform(): BelongsTo
    {
        return $this->belongsTo(Platform::class);
    }

    public function productCategory(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class);
    }

    public function scopeRealData(Builder $query): Builder
    {
        return $query->where('is_seed', false);
    }
}
