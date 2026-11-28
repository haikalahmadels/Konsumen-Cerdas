<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['question_id', 'question_option_id', 'is_correct'])]
class TestAnswer extends Model
{
    protected function casts(): array
    {
        return ['is_correct' => 'boolean'];
    }

    // withTrashed: results must still show questions an admin removed after the test.
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class)->withTrashed();
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(QuestionOption::class, 'question_option_id');
    }
}
