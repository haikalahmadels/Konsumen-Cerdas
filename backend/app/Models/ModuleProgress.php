<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'edu_module_id', 'completed_at'])]
class ModuleProgress extends Model
{
    protected $table = 'module_progress';

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }
}
