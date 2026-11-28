<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreQuestionRequest;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class QuestionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search'));
        $page = Question::with('options')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('question_text', 'like', "%{$search}%")
                ->orWhere('case_content', 'like', "%{$search}%")))
            ->orderBy('competency')->orderBy('id')
            ->paginate(min(max((int) $request->query('per_page', 15), 1), 50));

        return response()->json([
            'data' => $page->getCollection()->map(fn ($q) => $this->present($q)),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }

    public function store(StoreQuestionRequest $request): JsonResponse
    {
        $question = DB::transaction(fn () => $this->save(new Question, $request));

        return response()->json(['data' => $this->present($question)], 201);
    }

    public function update(StoreQuestionRequest $request, Question $question): JsonResponse
    {
        return response()->json(['data' => $this->present(DB::transaction(fn () => $this->save($question, $request)))]);
    }

    public function destroy(Question $question): Response
    {
        $question->delete();

        return response()->noContent();
    }

    // Options are edited in place by label: test_answers reference their ids, so rows are never deleted.
    private function save(Question $question, StoreQuestionRequest $request): Question
    {
        $question->fill($request->safe()->except('options'))->save();
        foreach ($request->validated('options') as $o) {
            $question->options()->updateOrCreate(
                ['label' => $o['label']],
                ['option_text' => $o['option_text'], 'is_correct' => filter_var($o['is_correct'], FILTER_VALIDATE_BOOLEAN)],
            );
        }

        return $question->load('options');
    }

    private function present(Question $q): array
    {
        return [
            'id' => $q->id,
            'competency' => $q->competency,
            'case_content' => $q->case_content,
            'question_text' => $q->question_text,
            'explanation' => $q->explanation,
            'is_active' => $q->is_active,
            'options' => $q->options->map(fn ($o) => ['id' => $o->id, 'label' => $o->label, 'option_text' => $o->option_text, 'is_correct' => $o->is_correct])->values(),
        ];
    }
}
