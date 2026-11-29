<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StatsRequest;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;

class StatsController extends Controller
{
    public function public(StatsRequest $request, DashboardService $dashboard): JsonResponse
    {
        [$from, $to] = $request->range();

        return response()->json(['data' => $dashboard->publicStats($from, $to, $request->realOnly())]);
    }
}
