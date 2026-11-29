<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['complaint_template_id', 'title', 'form_data'])]
class ComplaintDraft extends Model
{
    protected function casts(): array
    {
        return ['form_data' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // drafts keep working after the template is deactivated or soft-deleted
    public function template(): BelongsTo
    {
        return $this->belongsTo(ComplaintTemplate::class, 'complaint_template_id')->withTrashed();
    }
}
