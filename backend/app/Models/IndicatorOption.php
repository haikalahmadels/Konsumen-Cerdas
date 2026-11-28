<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['risk_indicator_id', 'label', 'risk_value', 'explanation', 'red_flag_key', 'sort_order'])]
class IndicatorOption extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['risk_value' => 'integer'];
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(RiskIndicator::class, 'risk_indicator_id');
    }
}
