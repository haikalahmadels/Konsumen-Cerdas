<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommunityReportRequest;
use App\Models\CommunityReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommunityReportController extends Controller
{
    public function store(StoreCommunityReportRequest $request): JsonResponse
    {
        $user = $request->user();
        // Counted in the database (rolling 24 h), so a cache clear does not reset it.
        // shortcut: count-then-insert lets two parallel posts reach 6; fine for a per-user soft limit.
        if ($user->communityReports()->where('created_at', '>', now()->subDay())->count() >= CommunityReport::DAILY_LIMIT) {
            throw new ApiException('Batas 5 laporan per hari tercapai. Coba lagi besok.', 'TOO_MANY_REQUESTS', 429);
        }
        $report = $user->communityReports()->create($request->validated());

        return response()->json(['data' => [
            'id' => $report->id,
            'status' => 'pending',
            'message' => 'Terima kasih. Laporan Anda akan ditinjau admin sebelum masuk statistik.',
            'created_at' => $report->created_at->toIso8601String(),
        ]], 201);
    }

    public function mine(Request $request): JsonResponse
    {
        $page = $request->user()->communityReports()->with(['platform', 'productCategory', 'fraudMode'])
            ->latest()->latest('id')
            ->paginate(min(max((int) $request->query('per_page', 15), 1), 50));

        return response()->json([
            'data' => $page->getCollection()->map(fn (CommunityReport $r) => [
                'id' => $r->id,
                'platform' => $r->platform->only(['id', 'name']),
                'product_category' => $r->productCategory->only(['id', 'name']),
                'fraud_mode' => $r->fraudMode->only(['id', 'name']),
                'store_name' => $r->store_name, // the reporter's own input, shown back only to them
                'chronology' => $r->chronology,
                'loss_amount' => $r->lossForJson(),
                'status' => $r->status,
                'admin_note' => $r->admin_note,
                'created_at' => $r->created_at->toIso8601String(),
            ]),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }
}
