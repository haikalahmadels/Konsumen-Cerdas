<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['review_attempt_id', 'review_case_id', 'position', 'answer_is_fake', 'is_correct'])]
class ReviewAttemptItem extends Model
{
    protected function casts(): array
    {
        return ['answer_is_fake' => 'boolean', 'is_correct' => 'boolean', 'position' => 'integer'];
    }

    // withTrashed: a case deleted after the session still grades and explains correctly
    public function reviewCase(): BelongsTo
    {
        return $this->belongsTo(ReviewCase::class)->withTrashed();
    }
}
