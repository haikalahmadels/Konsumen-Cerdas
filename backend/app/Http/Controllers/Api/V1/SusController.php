<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSusRequest;
use App\Models\SusResponse;
use App\Models\TestAttempt;
use App\Services\TestScoringService;
use Illuminate\Http\JsonResponse;

class SusController extends Controller
{
    public function store(StoreSusRequest $request, TestScoringService $scoring): JsonResponse
    {
        $user = $request->user();
        if (! TestAttempt::where('user_id', $user->id)->where('type', 'post')->submitted()->exists()) {
            throw new ApiException('Kuesioner terbuka setelah post-test dikumpulkan.', 'SUS_LOCKED', 403);
        }

        $answers = $request->safe()->only(array_map(fn ($i) => "q{$i}", range(1, 10)));
        // createOrFirst on the unique user_id: a double submit cannot create two rows.
        $sus = SusResponse::createOrFirst(['user_id' => $user->id], [...$answers, 'sus_score' => $scoring->susScore(array_values($answers))]);
        if (! $sus->wasRecentlyCreated) {
            throw new ApiException('Kuesioner sudah pernah kamu isi.', 'SUS_ALREADY_SUBMITTED', 409);
        }

        return response()->json(['data' => ['sus_score' => $sus->sus_score, 'created_at' => $sus->created_at->toIso8601String()]], 201);
    }
}
