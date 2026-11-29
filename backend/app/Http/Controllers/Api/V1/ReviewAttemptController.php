<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewAnswerRequest;
use App\Models\ReviewAttempt;
use App\Services\ReviewSimulationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// API.md §8. Public: holding the uuid is enough; a token links the session to the participant.
class ReviewAttemptController extends Controller
{
    public function __construct(private ReviewSimulationService $simulation) {}

    public function store(Request $request): JsonResponse
    {
        $attempt = $this->simulation->start($request->user('sanctum'));

        return response()->json(['data' => [
            'uuid' => $attempt->uuid,
            'total_items' => $attempt->total_items,
            'started_at' => $attempt->started_at->toIso8601String(),
            'items' => $attempt->items->map(fn ($i) => $this->simulation->publicCase($i->reviewCase))->all(),
        ]], 201);
    }

    public function answer(ReviewAnswerRequest $request, ReviewAttempt $reviewAttempt): JsonResponse
    {
        return response()->json(['data' => $this->simulation->answer($reviewAttempt, (int) $request->input('review_case_id'), $request->boolean('answer_is_fake'))]);
    }

    public function show(ReviewAttempt $reviewAttempt): JsonResponse
    {
        return response()->json(['data' => $this->simulation->summary($reviewAttempt)]);
    }
}
