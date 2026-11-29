<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['reviewer_name', 'product_name', 'rating', 'review_text', 'posted_label', 'is_fake', 'red_flags', 'explanation', 'edu_module_id', 'is_active'])]
class ReviewCase extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['rating' => 'integer', 'is_fake' => 'boolean', 'red_flags' => 'array', 'is_active' => 'boolean'];
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(EduModule::class, 'edu_module_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReviewAttemptItem::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    // "dinda" → "d***a": shown names stay fictional and never look like a real account handle.
    public function maskedName(): string
    {
        $n = $this->reviewer_name;

        return mb_strlen($n) <= 2 ? mb_substr($n, 0, 1).'***' : mb_substr($n, 0, 1).'***'.mb_substr($n, -1);
    }
}
