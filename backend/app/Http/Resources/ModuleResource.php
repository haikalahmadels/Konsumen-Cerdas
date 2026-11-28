<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// API.md §6. `is_completed` is set by the controller: true/false for a signed-in user, null for guests.
class ModuleResource extends JsonResource
{
    public function __construct($resource, private ?bool $completed = null, private bool $withContent = false)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'category' => $this->category,
            'summary' => $this->summary,
            ...($this->withContent ? ['content' => $this->content] : []),
            'reading_minutes' => $this->reading_minutes,
            'is_completed' => $this->completed,
        ];
    }
}
