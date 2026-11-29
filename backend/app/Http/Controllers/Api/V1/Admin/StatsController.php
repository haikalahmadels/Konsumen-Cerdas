<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StatsRequest;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;

class StatsController extends Controller
{
    public function show(StatsRequest $request, DashboardService $dashboard): JsonResponse
    {
        [$from, $to] = $request->range();

        return response()->json(['data' => $dashboard->adminStats($from, $to)]);
    }
}
