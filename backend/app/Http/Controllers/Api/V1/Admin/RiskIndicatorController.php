<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRiskIndicatorRequest;
use App\Http\Requests\UpdateWeightsRequest;
use App\Http\Resources\AdminIndicatorResource;
use App\Models\RiskIndicator;
use App\Services\RiskScoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class RiskIndicatorController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $indicators = RiskIndicator::with('options')->orderBy('sort_order')->orderBy('id')->get();

        return AdminIndicatorResource::collection($indicators)->additional([
            'meta' => ['weight_total' => round((float) RiskIndicator::active()->sum('weight'), 4)],
        ]);
    }

    public function store(StoreRiskIndicatorRequest $request): JsonResponse
    {
        $indicator = RiskIndicator::create($request->validated());

        return (new AdminIndicatorResource($indicator->load('options')))->response()->setStatusCode(201);
    }

    // Single edits may leave the total ≠ 1; public scoring then answers WEIGHTS_SUM_INVALID until fixed.
    public function update(StoreRiskIndicatorRequest $request, RiskIndicator $riskIndicator): AdminIndicatorResource
    {
        $riskIndicator->update($request->validated());

        return new AdminIndicatorResource($riskIndicator->load('options'));
    }

    public function destroy(RiskIndicator $riskIndicator): Response
    {
        $riskIndicator->delete();

        return response()->noContent();
    }

    public function updateWeights(UpdateWeightsRequest $request, RiskScoringService $scoring): AnonymousResourceCollection
    {
        $weights = collect($request->validated('weights'));
        $scoring->assertWeightsValid($weights->pluck('weight')->map(fn ($w) => (float) $w)->all());

        DB::transaction(function () use ($weights) {
            foreach ($weights as $w) {
                RiskIndicator::whereKey($w['id'])->update(['weight' => $w['weight']]);
            }
        });

        return $this->index();
    }
}
