<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminModuleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'category' => $this->category,
            'summary' => $this->summary,
            'content' => $this->content,
            'reading_minutes' => $this->reading_minutes,
            'sort_order' => $this->sort_order,
            'is_published' => (bool) $this->is_published,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
