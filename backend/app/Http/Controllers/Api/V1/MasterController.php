<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\NamedResource;
use App\Models\FraudMode;
use App\Models\Platform;
use App\Models\ProductCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MasterController extends Controller
{
    public function platforms(): AnonymousResourceCollection
    {
        return NamedResource::collection(Platform::orderBy('id')->get());
    }

    public function productCategories(): AnonymousResourceCollection
    {
        return NamedResource::collection(ProductCategory::orderBy('id')->get());
    }

    public function fraudModes(): JsonResponse
    {
        return response()->json(['data' => FraudMode::orderBy('id')->get(['id', 'name', 'description'])]);
    }
}
