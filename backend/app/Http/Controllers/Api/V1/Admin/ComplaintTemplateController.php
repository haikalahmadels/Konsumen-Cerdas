<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreComplaintTemplateRequest;
use App\Models\ComplaintTemplate;
use App\Services\ComplaintLetterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

// Admin CRUD for F6 templates. Delete is soft, so saved drafts keep their template.
class ComplaintTemplateController extends Controller
{
    public function __construct(private ComplaintLetterService $svc) {}

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search'));
        $page = ComplaintTemplate::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhere('body', 'like', "%{$search}%")))
            ->orderBy('id')
            ->paginate(min(max((int) $request->query('per_page', 15), 1), 50));

        return response()->json([
            'data' => $page->getCollection()->map(fn ($t) => $this->present($t)),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }

    public function store(StoreComplaintTemplateRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->present(ComplaintTemplate::create($request->validated())->refresh())], 201);
    }

    public function update(StoreComplaintTemplateRequest $request, ComplaintTemplate $complaintTemplate): JsonResponse
    {
        $complaintTemplate->update($request->validated());

        return response()->json(['data' => $this->present($complaintTemplate)]);
    }

    public function destroy(ComplaintTemplate $complaintTemplate): Response
    {
        $complaintTemplate->delete();

        return response()->noContent();
    }

    private function present(ComplaintTemplate $t): array
    {
        return [...$t->only(['id', 'name', 'target', 'body', 'legal_basis', 'is_active']), 'placeholders' => $this->svc->placeholders($t->body)];
    }
}
