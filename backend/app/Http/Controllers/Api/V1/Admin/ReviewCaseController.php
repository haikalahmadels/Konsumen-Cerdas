<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReviewCaseRequest;
use App\Models\ReviewCase;
use App\Support\RedFlags;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

// Admin CRUD for the F5 review bank. No export: the PRD forbids features that output reviews.
class ReviewCaseController extends Controller
{
    private const MEANING = ['reviewer_name', 'product_name', 'rating', 'review_text', 'posted_label', 'is_fake', 'red_flags', 'edu_module_id'];

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search'));
        $page = ReviewCase::withExists($this->answered())
            ->when($request->filled('is_fake'), fn ($q) => $q->where('is_fake', $request->boolean('is_fake')))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('review_text', 'like', "%{$search}%")
                ->orWhere('product_name', 'like', "%{$search}%")))
            ->orderBy('id')
            ->paginate(min(max((int) $request->query('per_page', 15), 1), 50));

        return response()->json([
            'data' => $page->getCollection()->map(fn ($c) => $this->present($c)),
            'meta' => [
                'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total(),
                // the form's red-flag choices, so the frontend keeps no second copy of the vocabulary
                'red_flag_options' => collect(RedFlags::LABELS)->map(fn ($label, $tag) => ['tag' => $tag, 'label' => $label])->values(),
            ],
        ]);
    }

    public function store(StoreReviewCaseRequest $request): JsonResponse
    {
        $case = ReviewCase::create($this->fields($request));

        return response()->json(['data' => $this->present($case->loadExists($this->answered()))], 201);
    }

    public function update(StoreReviewCaseRequest $request, ReviewCase $reviewCase): JsonResponse
    {
        // Answered cases are part of past sessions' results: only is_active and the explanation may change.
        if ($reviewCase->items()->whereNotNull('answer_is_fake')->exists()) {
            $sent = $this->fields($request);
            // red flags compare as a set: reordering the same tags is not a change
            $norm = fn ($v) => is_array($v) ? collect($v)->sort()->values()->all() : $v;
            $changed = collect(self::MEANING)->contains(fn ($f) => $norm($sent[$f] ?? null) != $norm($reviewCase->{$f}));
            if ($changed) {
                throw new ApiException('Ulasan ini sudah dijawab peserta. Nonaktifkan ulasan ini lalu buat ulasan baru.', 'REVIEW_CASE_IN_USE', 409);
            }
            $reviewCase->update($request->safe()->only(['is_active', 'explanation']));
        } else {
            $reviewCase->update($this->fields($request));
        }

        return response()->json(['data' => $this->present($reviewCase->loadExists($this->answered()))]);
    }

    // "in use" = answered at least once (drawn but unanswered items do not freeze a case)
    private function answered(): array
    {
        return ['items as in_use' => fn ($q) => $q->whereNotNull('answer_is_fake')];
    }

    public function destroy(ReviewCase $reviewCase): Response
    {
        $reviewCase->delete();

        return response()->noContent();
    }

    private function fields(StoreReviewCaseRequest $request): array
    {
        $v = $request->validated();
        $v['red_flags'] = $request->boolean('is_fake') ? array_values($v['red_flags'] ?? []) : null;

        return $v;
    }

    private function present(ReviewCase $c): array
    {
        return [
            ...$c->only(['id', 'reviewer_name', 'product_name', 'rating', 'review_text', 'posted_label', 'is_fake', 'red_flags', 'explanation', 'edu_module_id', 'is_active']),
            'in_use' => (bool) $c->in_use,
        ];
    }
}
