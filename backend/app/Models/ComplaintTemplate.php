<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'target', 'body', 'legal_basis', 'is_active'])]
class ComplaintTemplate extends Model
{
    use SoftDeletes;

    public const TARGETS = ['penjual', 'platform', 'lembaga'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function drafts(): HasMany
    {
        return $this->hasMany(ComplaintDraft::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
