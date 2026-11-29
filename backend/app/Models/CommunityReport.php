<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// status, admin_note, reviewer and is_seed are not fillable: only moderation and seeders set them.
#[Fillable(['platform_id', 'product_category_id', 'fraud_mode_id', 'store_name', 'chronology', 'loss_amount'])]
class CommunityReport extends Model
{
    public const DAILY_LIMIT = 5;

    protected function casts(): array
    {
        return ['loss_amount' => 'decimal:2', 'is_seed' => 'boolean', 'reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function platform(): BelongsTo
    {
        return $this->belongsTo(Platform::class);
    }

    public function productCategory(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class);
    }

    public function fraudMode(): BelongsTo
    {
        return $this->belongsTo(FraudMode::class);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    // rupiah: whole numbers as integers in JSON (350000, not "350000.00")
    public function lossForJson(): int|float|null
    {
        if ($this->loss_amount === null) {
            return null;
        }
        $v = (float) $this->loss_amount;

        return floor($v) == $v ? (int) $v : $v;
    }
}
