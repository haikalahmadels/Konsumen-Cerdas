<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['risk_indicator_id', 'indicator_option_id', 'weight_snapshot', 'risk_value_snapshot', 'weighted_score'])]
class AssessmentAnswer extends Model
{
    protected function casts(): array
    {
        return ['weight_snapshot' => 'float', 'risk_value_snapshot' => 'integer', 'weighted_score' => 'float'];
    }

    // withTrashed: old results must still render after admins soft-delete an indicator or option.
    public function indicator(): BelongsTo
    {
        return $this->belongsTo(RiskIndicator::class, 'risk_indicator_id')->withTrashed();
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(IndicatorOption::class, 'indicator_option_id')->withTrashed();
    }
}
