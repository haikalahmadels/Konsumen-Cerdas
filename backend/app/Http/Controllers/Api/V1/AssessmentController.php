<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssessmentRequest;
use App\Http\Resources\AssessmentResource;
use App\Http\Resources\AssessmentSummaryResource;
use App\Models\Assessment;
use App\Models\RiskIndicator;
use App\Services\RiskScoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class AssessmentController extends Controller
{
    private const WITH = ['platform', 'productCategory', 'answers.indicator.eduModule', 'answers.option'];

    public function store(StoreAssessmentRequest $request, RiskScoringService $scoring): JsonResponse
    {
        $assessment = DB::transaction(function () use ($request, $scoring) {
            $indicators = RiskIndicator::active()->with('options')->get()->keyBy('id');
            $scoring->assertWeightsValid($indicators->pluck('weight')->all());

            $rows = collect($request->validated('answers'))->map(function ($a) use ($indicators) {
                $indicator = $indicators[(int) $a['risk_indicator_id']];
                $option = $indicator->options->firstWhere('id', (int) $a['indicator_option_id']);

                return [
                    'risk_indicator_id' => $indicator->id,
                    'indicator_option_id' => $option->id,
                    'weight_snapshot' => $indicator->weight,
                    'risk_value_snapshot' => $option->risk_value,
                    'weighted_score' => round($indicator->weight * $option->risk_value, 2),
                    'red_flag_key' => $option->red_flag_key,
                ];
            });

            $result = $scoring->score($rows->map(fn ($r) => [
                'weight' => $r['weight_snapshot'],
                'risk_value' => $r['risk_value_snapshot'],
                'red_flag_key' => $r['red_flag_key'],
            ])->all());

            $assessment = Assessment::create([
                'user_id' => $request->user('sanctum')?->id, // Publik+: linked only when a valid token is sent
                ...$request->safe()->only(['platform_id', 'product_category_id', 'store_name']),
                'total_score' => $result['total_score'],
                'risk_level' => $result['risk_level'],
                'is_overridden' => $result['is_overridden'],
            ]);
            $assessment->answers()->createMany($rows->map(fn ($r) => collect($r)->except('red_flag_key')->all())->all());

            return $assessment;
        });

        return (new AssessmentResource($assessment->load(self::WITH)))->response()->setStatusCode(201);
    }

    public function show(Assessment $assessment): AssessmentResource
    {
        return new AssessmentResource($assessment->load(self::WITH));
    }

    public function mine(Request $request): AnonymousResourceCollection
    {
        $query = Assessment::where('user_id', $request->user()->id)
            ->with(['platform', 'productCategory'])
            ->latest()
            ->latest('id');

        if (in_array($request->query('risk_level'), ['rendah', 'sedang', 'tinggi'], true)) {
            $query->where('risk_level', $request->query('risk_level'));
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 50);

        return AssessmentSummaryResource::collection($query->paginate($perPage));
    }
}
