<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreIndicatorOptionRequest;
use App\Http\Resources\AdminOptionResource;
use App\Models\IndicatorOption;
use App\Models\RiskIndicator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class IndicatorOptionController extends Controller
{
    public function store(StoreIndicatorOptionRequest $request, RiskIndicator $riskIndicator): JsonResponse
    {
        $option = $riskIndicator->options()->create($request->validated());

        return (new AdminOptionResource($option))->response()->setStatusCode(201);
    }

    public function update(StoreIndicatorOptionRequest $request, IndicatorOption $indicatorOption): AdminOptionResource
    {
        $indicatorOption->update($request->validated());

        return new AdminOptionResource($indicatorOption);
    }

    public function destroy(IndicatorOption $indicatorOption): Response
    {
        $indicatorOption->delete();

        return response()->noContent();
    }
}
