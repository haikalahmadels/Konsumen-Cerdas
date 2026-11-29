<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ComplaintDraftRequest;
use App\Models\ComplaintDraft;
use App\Services\ComplaintLetterService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

// The only place a letter is stored: when a signed-in user chooses "Simpan draf" (PRD F6).
class ComplaintDraftController extends Controller
{
    private const MAX_DRAFTS = 50;

    public function __construct(private ComplaintLetterService $svc) {}

    public function index(Request $request): JsonResponse
    {
        $page = $request->user()->complaintDrafts()->with('template')->latest('updated_at')->latest('id')
            ->paginate(min(max((int) $request->query('per_page', 15), 1), 50));

        return response()->json([
            'data' => $page->getCollection()->map(fn ($d) => $this->present($d)),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }

    public function store(ComplaintDraftRequest $request): JsonResponse
    {
        // shortcut: count-then-insert can let two parallel saves reach 51; fine for a soft per-user cap
        if ($request->user()->complaintDrafts()->count() >= self::MAX_DRAFTS) {
            throw ValidationException::withMessages(['title' => 'Batas 50 draf tercapai.']);
        }
        $draft = $request->user()->complaintDrafts()->create($this->fields($request));

        return response()->json(['data' => $this->present($draft->load('template'))], 201);
    }

    public function show(Request $request, ComplaintDraft $complaintDraft): JsonResponse
    {
        $this->own($request, $complaintDraft);

        return response()->json(['data' => $this->present($complaintDraft->load('template'))]);
    }

    public function update(ComplaintDraftRequest $request, ComplaintDraft $complaintDraft): JsonResponse
    {
        $complaintDraft->update($this->fields($request));

        return response()->json(['data' => $this->present($complaintDraft->load('template'))]);
    }

    public function destroy(Request $request, ComplaintDraft $complaintDraft): Response
    {
        $this->own($request, $complaintDraft);
        $complaintDraft->delete();

        return response()->noContent();
    }

    private function own(Request $request, ComplaintDraft $draft): void
    {
        throw_unless($draft->user_id === $request->user()->id, AuthorizationException::class);
    }

    private function fields(ComplaintDraftRequest $request): array
    {
        return ['title' => $request->validated('title'), 'complaint_template_id' => $request->template()->id, 'form_data' => $request->formData()];
    }

    private function present(ComplaintDraft $d): array
    {
        $t = $d->template;

        return [
            'id' => $d->id,
            'title' => $d->title,
            'complaint_template' => [
                'id' => $t->id, 'name' => $t->name, 'target' => $t->target,
                'placeholders' => $this->svc->placeholders($t->body), 'legal_basis' => $t->legal_basis,
            ],
            'template_active' => $t->is_active && ! $t->trashed(),
            'form_data' => (object) $d->form_data,
            'created_at' => $d->created_at->toIso8601String(),
            'updated_at' => $d->updated_at->toIso8601String(),
        ];
    }
}
