<?php

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\TestAttempt;
use App\Models\User;
use App\Models\Assessment;
use App\Models\EduModule;
use App\Models\ModuleProgress;
use App\Models\Platform;
use App\Models\ProductCategory;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->user = User::factory()->create();
});

function keysIn(array $a): array
{
    $keys = [];
    foreach ($a as $k => $v) {
        if (is_string($k)) {
            $keys[] = $k;
        }
        if (is_array($v)) {
            $keys = [...$keys, ...keysIn($v)];
        }
    }

    return $keys;
}

// Answers for every served question: all correct, or all wrong.
function answersFor(array $served, bool $correct = true): array
{
    return collect($served)->map(fn ($q) => [
        'question_id' => $q['id'],
        'question_option_id' => QuestionOption::where('question_id', $q['id'])->where('is_correct', $correct)->value('id'),
    ])->all();
}

// Meets the post-test requirements (3 modules + 1 simulation session + 1 assessment after the pre-test).
function unlockPost(User $user): void
{
    EduModule::orderBy('sort_order')->take(3)->get()->each(fn ($m) => ModuleProgress::firstOrCreate(['user_id' => $user->id, 'edu_module_id' => $m->id], ['completed_at' => now()]));
    Assessment::create(['user_id' => $user->id, 'platform_id' => Platform::value('id'), 'product_category_id' => ProductCategory::value('id'), 'total_score' => 0, 'risk_level' => 'rendah']);
    finishSimulation($user);
}

function startTest(string $type)
{
    return test()->actingAs(test()->user, 'sanctum')->postJson("/api/v1/tests/{$type}/attempts");
}

it('starts a pre-test with 18 questions and no answers or explanations', function () {
    $res = startTest('pre')->assertCreated();
    expect($res->json('data.total_questions'))->toBe(18)
        ->and($res->json('data.questions'))->toHaveCount(18)
        ->and(array_intersect(keysIn($res->json()), ['is_correct', 'explanation']))->toBe([]);
    expect(array_keys($res->json('data.questions.0.options.0')))->toBe(['id', 'option_text']);
});

it('resumes the same attempt in the same order', function () {
    $first = startTest('pre')->json('data');
    $again = startTest('pre')->assertOk()->json('data');
    expect($again['attempt_id'])->toBe($first['attempt_id'])
        ->and(array_column($again['questions'], 'id'))->toBe(array_column($first['questions'], 'id'))
        ->and(array_column($again['questions'][0]['options'], 'id'))->toBe(array_column($first['questions'][0]['options'], 'id'));
    expect(TestAttempt::count())->toBe(1);
});

it('scores a fully correct pre-test as 100', function () {
    $a = startTest('pre')->json('data');
    $res = $this->actingAs($this->user, 'sanctum')->postJson("/api/v1/test-attempts/{$a['attempt_id']}/submit", ['answers' => answersFor($a['questions'])])->assertOk();
    expect($res->json('data.score'))->toEqual(100)
        ->and($res->json('data.correct_count'))->toBe(18)
        ->and($res->json('data.pretest_score'))->toBeNull()
        ->and($res->json('data.n_gain'))->toBeNull()
        ->and(array_column($res->json('data.by_competency'), 'competency'))->toBe(Question::COMPETENCIES);
});

it('rejects answers that do not match the served attempt', function (Closure $mutate) {
    $a = startTest('pre')->json('data');
    $answers = $mutate(answersFor($a['questions']), $a);
    $this->actingAs($this->user, 'sanctum')->postJson("/api/v1/test-attempts/{$a['attempt_id']}/submit", ['answers' => $answers])
        ->assertUnprocessable()
        ->assertJsonPath('errors.answers.0', 'Jawab semua soal dengan pilihan yang tersedia.');
    expect(TestAttempt::first()->submitted_at)->toBeNull();
})->with([
    'missing one' => [fn () => fn ($ans) => array_slice($ans, 1)],
    'duplicate' => [fn () => fn ($ans) => [...array_slice($ans, 1), $ans[1]]],
    'option of another question' => [fn () => function ($ans) {
        $ans[0]['question_option_id'] = $ans[1]['question_option_id'];

        return $ans;
    }],
    'question not served' => [fn () => function ($ans) {
        $q = Question::create(['competency' => 'toko_berisiko', 'question_text' => 'Baru', 'is_active' => true]);
        $o = QuestionOption::create(['question_id' => $q->id, 'label' => 'A', 'option_text' => 'x', 'is_correct' => true]);
        $ans[0] = ['question_id' => $q->id, 'question_option_id' => $o->id];

        return $ans;
    }],
]);

it('refuses a second submit', function () {
    $a = startTest('pre')->json('data');
    $body = ['answers' => answersFor($a['questions'])];
    $this->actingAs($this->user, 'sanctum')->postJson("/api/v1/test-attempts/{$a['attempt_id']}/submit", $body)->assertOk();
    $this->actingAs($this->user, 'sanctum')->postJson("/api/v1/test-attempts/{$a['attempt_id']}/submit", $body)
        ->assertStatus(409)->assertJsonPath('code', 'TEST_ALREADY_SUBMITTED');
    startTest('pre')->assertStatus(409)->assertJsonPath('code', 'TEST_ALREADY_SUBMITTED');
});

it('forbids submitting someone else\'s attempt', function () {
    $a = startTest('pre')->json('data');
    $this->actingAs(User::factory()->create(), 'sanctum')
        ->postJson("/api/v1/test-attempts/{$a['attempt_id']}/submit", ['answers' => answersFor($a['questions'])])
        ->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
});

it('accepts a served question that an admin deactivated mid-attempt', function () {
    $a = startTest('pre')->json('data');
    Question::whereKey($a['questions'][0]['id'])->update(['is_active' => false]);
    Question::find($a['questions'][1]['id'])->delete();
    $this->actingAs($this->user, 'sanctum')->postJson("/api/v1/test-attempts/{$a['attempt_id']}/submit", ['answers' => answersFor($a['questions'])])->assertOk();
});

it('requires the pre-test before the post-test', function () {
    startTest('post')->assertForbidden()->assertJsonPath('code', 'PRETEST_REQUIRED');
});

it('stores a null N-gain when the pre-test was already 100', function () {
    $pre = startTest('pre')->json('data');
    $this->actingAs($this->user, 'sanctum')->postJson("/api/v1/test-attempts/{$pre['attempt_id']}/submit", ['answers' => answersFor($pre['questions'])]);
    unlockPost($this->user);
    $post = startTest('post')->assertCreated()->json('data');
    $res = $this->actingAs($this->user, 'sanctum')->postJson("/api/v1/test-attempts/{$post['attempt_id']}/submit", ['answers' => answersFor($post['questions'])])->assertOk();
    expect($res->json('data.pretest_score'))->toEqual(100)->and($res->json('data.n_gain'))->toBeNull()->and($res->json('data.n_gain_category'))->toBeNull();
});

it('shows the review only after the post-test', function () {
    $pre = startTest('pre')->json('data');
    $this->actingAs($this->user, 'sanctum')->postJson("/api/v1/test-attempts/{$pre['attempt_id']}/submit", ['answers' => answersFor($pre['questions'], false)]);
    $r = $this->actingAs($this->user, 'sanctum')->getJson('/api/v1/me/test-results')->assertOk();
    expect($r->json('data.pre.score'))->toEqual(0)->and($r->json('data.post'))->toBeNull()->and($r->json('data.review'))->toBe([]);

    unlockPost($this->user);
    $post = startTest('post')->json('data');
    $this->actingAs($this->user, 'sanctum')->postJson("/api/v1/test-attempts/{$post['attempt_id']}/submit", ['answers' => answersFor($post['questions'])]);
    $r = $this->actingAs($this->user, 'sanctum')->getJson('/api/v1/me/test-results')->json('data');
    expect($r['n_gain'])->toEqual(1)->and($r['n_gain_category'])->toBe('tinggi')->and($r['review'])->toHaveCount(18);
    expect($r['review'][0])->toHaveKeys(['question_id', 'question_text', 'your_option', 'correct_option', 'is_correct', 'explanation']);
});
