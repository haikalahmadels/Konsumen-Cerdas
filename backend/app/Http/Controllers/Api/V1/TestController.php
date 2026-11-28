<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitTestRequest;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\TestAttempt;
use App\Services\EvaluationProgressService;
use App\Services\TestScoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TestController extends Controller
{
    public function __construct(private TestScoringService $scoring) {}

    public function start(Request $request, string $type, EvaluationProgressService $progress): JsonResponse
    {
        $user = $request->user();
        $existing = TestAttempt::where('user_id', $user->id)->where('type', $type)->first();

        if ($existing?->submitted_at) {
            throw new ApiException('Tes ini sudah kamu kumpulkan.', 'TEST_ALREADY_SUBMITTED', 409);
        }
        if (! $existing && $type === 'post') {
            $progress->assertPosttestUnlocked($user);
        }

        // createOrFirst: two tabs starting at once end up with the same attempt (unique user_id + type).
        $attempt = $existing ?? TestAttempt::createOrFirst(
            ['user_id' => $user->id, 'type' => $type],
            ['question_order' => $this->shuffledQuestions(), 'started_at' => now()],
        );

        return response()->json(['data' => $this->served($attempt)], $attempt->wasRecentlyCreated ? 201 : 200);
    }

    public function submit(SubmitTestRequest $request, TestAttempt $testAttempt): JsonResponse
    {
        $result = DB::transaction(function () use ($request, $testAttempt) {
            $attempt = TestAttempt::whereKey($testAttempt->id)->lockForUpdate()->first(); // a double submit scores once
            if ($attempt->submitted_at) {
                throw new ApiException('Tes ini sudah kamu kumpulkan.', 'TEST_ALREADY_SUBMITTED', 409);
            }

            $chosen = collect($request->validated('answers'))->mapWithKeys(fn ($a) => [(int) $a['question_id'] => (int) $a['question_option_id']]);
            $correct = QuestionOption::whereIn('id', $chosen->values())->pluck('is_correct', 'id');
            $competency = Question::withTrashed()->whereIn('id', $chosen->keys())->pluck('competency', 'id');

            $rows = $chosen->map(fn ($optionId, $questionId) => [
                'question_id' => $questionId,
                'question_option_id' => $optionId,
                'is_correct' => (bool) $correct[$optionId],
            ])->values();
            $attempt->answers()->createMany($rows->all());

            $score = $this->scoring->score($rows->where('is_correct', true)->count(), $rows->count());
            $pre = $attempt->type === 'post'
                ? TestAttempt::where('user_id', $attempt->user_id)->where('type', 'pre')->value('score')
                : null;
            $gain = $pre === null ? null : $this->scoring->nGain((float) $pre, $score);

            $attempt->update(['score' => $score, 'n_gain' => $gain, 'submitted_at' => now()]);

            return [
                'attempt_id' => $attempt->id,
                'type' => $attempt->type,
                'score' => $score,
                'correct_count' => $rows->where('is_correct', true)->count(),
                'total_questions' => $rows->count(),
                'by_competency' => $this->byCompetency($rows->map(fn ($r) => ['competency' => $competency[$r['question_id']], 'is_correct' => $r['is_correct']])->all()),
                'pretest_score' => $pre === null ? null : (float) $pre,
                'n_gain' => $gain,
                'n_gain_category' => $this->scoring->nGainCategory($gain),
                'submitted_at' => $attempt->submitted_at->toIso8601String(),
            ];
        });

        return response()->json(['data' => $result]);
    }

    public function results(Request $request): JsonResponse
    {
        $attempts = TestAttempt::where('user_id', $request->user()->id)->submitted()->get()->keyBy('type');
        $post = $attempts->get('post');
        $summary = fn (?TestAttempt $a) => $a ? ['score' => $a->score, 'submitted_at' => $a->submitted_at->toIso8601String()] : null;

        // Explanations only after the post-test, so the pre-test does not leak answers.
        $review = [];
        if ($post) {
            $answers = $post->answers()->with(['question.options', 'option'])->get()->keyBy('question_id');
            foreach ($post->question_order as $served) {
                $a = $answers[$served['question_id']] ?? null;
                if (! $a) {
                    continue;
                }
                $review[] = [
                    'question_id' => $a->question_id,
                    'question_text' => $a->question->question_text,
                    'your_option' => $a->option->option_text,
                    'correct_option' => $a->question->options->firstWhere('is_correct', true)?->option_text,
                    'is_correct' => $a->is_correct,
                    'explanation' => $a->question->explanation,
                ];
            }
        }

        return response()->json(['data' => [
            'pre' => $summary($attempts->get('pre')),
            'post' => $summary($post),
            'n_gain' => $post?->n_gain,
            'n_gain_category' => $this->scoring->nGainCategory($post?->n_gain),
            'review' => $review,
        ]]);
    }

    private function shuffledQuestions(): array
    {
        return Question::active()->with('options')->get()->shuffle()->map(fn ($q) => [
            'question_id' => $q->id,
            'option_ids' => $q->options->pluck('id')->shuffle()->values()->all(),
        ])->values()->all();
    }

    // Served payload in the stored order; never includes is_correct or explanation (API.md §7.1).
    private function served(TestAttempt $attempt): array
    {
        $order = collect($attempt->question_order);
        $questions = Question::withTrashed()->whereIn('id', $order->pluck('question_id'))->get()->keyBy('id');
        $options = QuestionOption::whereIn('id', $order->pluck('option_ids')->flatten())->get()->keyBy('id');

        return [
            'attempt_id' => $attempt->id,
            'type' => $attempt->type,
            'started_at' => $attempt->started_at->toIso8601String(),
            'total_questions' => $order->count(),
            'questions' => $order->map(fn ($s) => [
                'id' => $s['question_id'],
                'competency' => $questions[$s['question_id']]->competency,
                'case_content' => $questions[$s['question_id']]->case_content,
                'question_text' => $questions[$s['question_id']]->question_text,
                'options' => collect($s['option_ids'])->map(fn ($id) => ['id' => $id, 'option_text' => $options[$id]->option_text])->values(),
            ])->values(),
        ];
    }

    private function byCompetency(array $answers): array
    {
        return collect($this->scoring->competencyScores($answers))
            ->filter(fn ($c) => $c['total'] > 0)
            ->map(fn ($c, $name) => ['competency' => $name, 'correct' => $c['correct'], 'total' => $c['total']])
            ->values()->all();
    }
}
