<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicIndicatorResource;
use App\Models\RiskIndicator;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RiskIndicatorController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return PublicIndicatorResource::collection(RiskIndicator::active()->with('options')->get());
    }
}
