<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['title', 'slug', 'category', 'summary', 'content', 'reading_minutes', 'sort_order', 'is_published'])]
class EduModule extends Model
{
    use SoftDeletes;

    public const CATEGORIES = ['hak_konsumen', 'toko_berisiko', 'ulasan_palsu', 'cara_komplain'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderBy('sort_order')->orderBy('id');
    }
}
