<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['code', 'question', 'description', 'weight', 'sort_order', 'is_active', 'edu_module_id'])]
class RiskIndicator extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['weight' => 'float', 'is_active' => 'boolean'];
    }

    public function options(): HasMany
    {
        return $this->hasMany(IndicatorOption::class)->orderBy('sort_order')->orderBy('id');
    }

    public function eduModule(): BelongsTo
    {
        return $this->belongsTo(EduModule::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}
