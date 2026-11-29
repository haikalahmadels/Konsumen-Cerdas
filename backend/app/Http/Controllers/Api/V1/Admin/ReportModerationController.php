<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ModerateReportRequest;
use App\Models\CommunityReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Moderation (API.md §12.7). Only approved reports reach /stats; store names stay inside /admin.
class ReportModerationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(['status' => ['nullable', 'in:pending,approved,rejected']]);
        $page = CommunityReport::with(['user:id,name', 'platform', 'productCategory', 'fraudMode'])
            ->where('status', $request->query('status', 'pending'))
            ->orderBy('created_at')->orderBy('id') // oldest first: the queue is worked in order
            ->paginate(min(max((int) $request->query('per_page', 15), 1), 50));

        return response()->json([
            'data' => $page->getCollection()->map(fn ($r) => $this->present($r)),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }

    public function update(ModerateReportRequest $request, CommunityReport $communityReport): JsonResponse
    {
        $communityReport->forceFill([
            'status' => $request->validated('status'),
            'admin_note' => $request->validated('admin_note'),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        return response()->json(['data' => $this->present($communityReport->load(['user:id,name', 'platform', 'productCategory', 'fraudMode']))]);
    }

    private function present(CommunityReport $r): array
    {
        return [
            'id' => $r->id,
            'user' => $r->user?->only(['id', 'name']),
            'platform' => $r->platform->only(['id', 'name']),
            'product_category' => $r->productCategory->only(['id', 'name']),
            'fraud_mode' => $r->fraudMode->only(['id', 'name']),
            'store_name' => $r->store_name,
            'chronology' => $r->chronology,
            'loss_amount' => $r->lossForJson(),
            'status' => $r->status,
            'admin_note' => $r->admin_note,
            'reviewed_by' => $r->reviewed_by,
            'reviewed_at' => $r->reviewed_at?->toIso8601String(),
            'is_seed' => $r->is_seed,
            'created_at' => $r->created_at->toIso8601String(),
        ];
    }
}
