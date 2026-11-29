<?php

use App\Models\ReviewAttempt;
use App\Models\ReviewCase;
use App\Models\TestAttempt;
use App\Models\User;
use Database\Seeders\ModuleSeeder;
use Database\Seeders\ReviewCaseSeeder;

beforeEach(fn () => $this->seed([ModuleSeeder::class, ReviewCaseSeeder::class]));

function startSession()
{
    return test()->postJson('/api/v1/review-attempts');
}

function answer(string $uuid, int $position, $fake)
{
    return test()->postJson("/api/v1/review-attempts/{$uuid}/answers", ['position' => $position, 'answer_is_fake' => $fake]);
}

// Answers every item: correctly, except the cases listed in $wrong.
function playAll(string $uuid, array $wrong = []): void
{
    foreach (ReviewAttempt::where('uuid', $uuid)->first()->items()->with('reviewCase')->get() as $item) {
        $truth = $item->reviewCase->is_fake;
        answer($uuid, $item->position, in_array($item->review_case_id, $wrong) ? ! $truth : $truth)->assertOk();
    }
}

it('starts a balanced session of 10 without the answer key', function () {
    $res = startSession()->assertCreated();
    $items = $res->json('data.items');
    expect($items)->toHaveCount(10)->and($res->json('data.total_items'))->toBe(10);
    expect(array_keys($items[0]))->toBe(['position', 'reviewer_name', 'product_name', 'rating', 'review_text', 'posted_label']);
    expect(array_column($items, 'position'))->toBe(range(1, 10));
    expect($res->getContent())->not->toContain('review_case_id')->not->toContain('is_fake')->not->toContain('red_flags')->not->toContain('explanation');
    expect(ReviewCase::whereIn('id', ReviewAttempt::first()->items()->pluck('review_case_id'))->where('is_fake', true)->count())->toBe(5);
    expect($items[0]['reviewer_name'])->toMatch('/^.\*\*\*.$/u');
    expect(ReviewAttempt::first()->user_id)->toBeNull();
});

it('links a signed-in participant and requires their pre-test', function () {
    $user = User::factory()->create();
    $this->actingAs($user, 'sanctum')->postJson('/api/v1/review-attempts')->assertForbidden()->assertJsonPath('code', 'PRETEST_REQUIRED');
    TestAttempt::create(['user_id' => $user->id, 'type' => 'pre', 'question_order' => [], 'score' => 50, 'started_at' => now(), 'submitted_at' => now()]);
    $this->actingAs($user, 'sanctum')->postJson('/api/v1/review-attempts')->assertCreated();
    expect(ReviewAttempt::first()->user_id)->toBe($user->id);
});

it('grades an answer and reveals only that item', function () {
    $uuid = startSession()->json('data.uuid');
    $item = ReviewAttempt::first()->items()->with('reviewCase')->first();
    $case = $item->reviewCase;

    $res = answer($uuid, $item->position, $case->is_fake)->assertOk();
    expect($res->json('data'))->toMatchArray([
        'position' => $item->position, 'is_correct' => true, 'is_fake' => $case->is_fake,
        'explanation' => $case->explanation, 'answered_count' => 1, 'correct_count' => 1, 'is_finished' => false,
    ]);
    expect(array_column($res->json('data.red_flags'), 'tag'))->toBe($case->red_flags ?? []);

    answer($uuid, $item->position, true)->assertStatus(409)->assertJsonPath('code', 'ITEM_ALREADY_ANSWERED');
    answer($uuid, 11, true)->assertNotFound();
    answer('00000000-0000-0000-0000-000000000000', 1, true)->assertNotFound();
    answer($uuid, 2, 'ya')->assertUnprocessable()->assertJsonValidationErrors('answer_is_fake');
    answer($uuid, 0, true)->assertUnprocessable()->assertJsonValidationErrors('position');
});

it('resumes: show lists items, keys only for answered ones', function () {
    $uuid = startSession()->json('data.uuid');
    $first = ReviewAttempt::first()->items()->with('reviewCase')->first();
    answer($uuid, $first->position, ! $first->reviewCase->is_fake);

    $d = $this->getJson("/api/v1/review-attempts/{$uuid}")->assertOk()->json('data');
    expect($d)->toMatchArray(['answered_count' => 1, 'correct_count' => 0, 'is_finished' => false])
        ->and($d)->not->toHaveKey('missed_red_flags');
    expect($d['items'][0]['result'])->toMatchArray(['answer_is_fake' => ! $first->reviewCase->is_fake, 'is_correct' => false]);
    expect($d['items'][1]['result'])->toBeNull()
        ->and(array_keys($d['items'][1]))->toBe(['position', 'reviewer_name', 'product_name', 'rating', 'review_text', 'posted_label', 'result']);
});

it('finishes with missed red flags and recommended modules', function () {
    $uuid = startSession()->json('data.uuid');
    $fakes = ReviewAttempt::first()->items()->with('reviewCase')->get()->pluck('reviewCase')->where('is_fake', true)->values();
    $missed = $fakes->take(2);
    playAll($uuid, $missed->pluck('id')->all());

    $d = $this->getJson("/api/v1/review-attempts/{$uuid}")->json('data');
    expect($d)->toMatchArray(['answered_count' => 10, 'correct_count' => 8, 'is_finished' => true])
        ->and($d['finished_at'])->not->toBeNull();
    $expected = $missed->flatMap->red_flags->countBy()->sortDesc();
    expect(array_column($d['missed_red_flags'], 'missed'))->toBe(array_values($expected->sortDesc()->all()));
    expect($d['missed_red_flags'][0]['label'])->toBeString();
    expect(count($d['recommended_modules']))->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(2);
    expect(array_keys($d['recommended_modules'][0]))->toBe(['slug', 'title']);
});

it('counts a double click once', function () {
    $uuid = startSession()->json('data.uuid');
    $item = ReviewAttempt::first()->items()->with('reviewCase')->first();
    answer($uuid, $item->position, $item->reviewCase->is_fake)->assertOk();
    answer($uuid, $item->position, $item->reviewCase->is_fake)->assertStatus(409);
    expect(ReviewAttempt::first()->correct_count)->toBe(1);
});

it('refuses to start when the bank is too small', function () {
    ReviewCase::where('is_fake', true)->skip(0)->take(11)->get()->each->update(['is_active' => false]);
    startSession()->assertStatus(503)->assertJsonPath('code', 'SIMULATION_UNAVAILABLE');
});

it('still grades a case deactivated mid-session', function () {
    $uuid = startSession()->json('data.uuid');
    $item = ReviewAttempt::first()->items()->with('reviewCase')->first();
    $item->reviewCase->update(['is_active' => false]);
    $item->reviewCase->delete();
    answer($uuid, $item->position, $item->reviewCase->is_fake)->assertOk()->assertJsonPath('data.is_correct', true);
});

it('never shows case ids in public responses', function () {
    $uuid = startSession()->json('data.uuid');
    answer($uuid, 1, true);
    expect($this->getJson("/api/v1/review-attempts/{$uuid}")->getContent())->not->toContain('review_case_id');
});
