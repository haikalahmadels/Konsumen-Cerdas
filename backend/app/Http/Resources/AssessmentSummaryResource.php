<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// History rows for the owner (API.md §5.4): includes store_name because it is the user's own data.
class AssessmentSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'total_score' => (float) $this->total_score,
            'risk_level' => $this->risk_level,
            'is_overridden' => (bool) $this->is_overridden,
            'platform' => new NamedResource($this->platform),
            'product_category' => new NamedResource($this->productCategory),
            'store_name' => $this->store_name,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
