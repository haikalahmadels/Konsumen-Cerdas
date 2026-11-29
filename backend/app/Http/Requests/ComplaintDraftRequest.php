<?php

namespace App\Http\Requests;

// POST and PUT /me/complaint-drafts (API.md §9.4): the letter rules plus a title, owner only.
class ComplaintDraftRequest extends ComplaintLetterRequest
{
    public function authorize(): bool
    {
        $draft = $this->route('complaint_draft');

        return ! $draft || $draft->user_id === $this->user()->id;
    }

    public function rules(): array
    {
        return [...parent::rules(), 'title' => ['required', 'string', 'max:150']];
    }
}
