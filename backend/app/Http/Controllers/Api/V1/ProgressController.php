<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\EvaluationProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProgressController extends Controller
{
    public function show(Request $request, EvaluationProgressService $progress): JsonResponse
    {
        return response()->json(['data' => $progress->for($request->user())]);
    }
}
