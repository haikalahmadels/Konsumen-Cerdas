<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['question_id', 'label', 'option_text', 'is_correct'])]
class QuestionOption extends Model
{
    protected function casts(): array
    {
        return ['is_correct' => 'boolean'];
    }
}
