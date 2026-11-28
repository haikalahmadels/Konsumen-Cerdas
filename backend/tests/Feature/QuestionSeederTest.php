<?php

use App\Models\Question;
use App\Models\TestAttempt;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

it('seeds 18 active questions with the PRD competency split', function () {
    expect(Question::active()->count())->toBe(18);
    expect(Question::selectRaw('competency, count(*) as n')->groupBy('competency')->pluck('n', 'competency')->map(fn ($n) => (int) $n)->sortKeys()->all())
        ->toBe(['hak_konsumen' => 4, 'langkah_komplain' => 4, 'toko_berisiko' => 5, 'ulasan_palsu' => 5]);
});

it('gives every question a case, an explanation and four options A-D with one correct', function () {
    foreach (Question::with('options')->get() as $q) {
        expect($q->case_content)->not->toBeEmpty()
            ->and($q->explanation)->not->toBeEmpty()
            ->and($q->options->pluck('label')->all())->toBe(['A', 'B', 'C', 'D'])
            ->and($q->options->where('is_correct', true)->count())->toBe(1);
    }
});

it('is idempotent', function () {
    $this->seed(DatabaseSeeder::class);
    expect(Question::count())->toBe(18);
});

it('allows only one attempt per user and type', function () {
    $user = User::factory()->create();
    $make = fn () => TestAttempt::create(['user_id' => $user->id, 'type' => 'pre', 'question_order' => [], 'started_at' => now()]);
    $make();
    expect($make)->toThrow(QueryException::class);
});
