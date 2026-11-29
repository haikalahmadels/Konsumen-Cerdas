<?php

use App\Models\Question;
use App\Models\SusResponse;
use App\Models\TestAnswer;
use App\Models\TestAttempt;
use App\Models\User;
use Database\Seeders\QuestionSeeder;

beforeEach(function () {
    $this->seed(QuestionSeeder::class);
    $this->admin = User::factory()->admin()->create();
});

// Attempt where the first $correct questions of each competency are answered correctly.
function attemptWith(User $user, string $type, array $correctPerCompetency, float $score, ?float $gain = null): void
{
    $attempt = TestAttempt::create(['user_id' => $user->id, 'type' => $type, 'question_order' => [], 'score' => $score, 'n_gain' => $gain, 'started_at' => now(), 'submitted_at' => now()]);
    foreach (Question::COMPETENCIES as $c) {
        foreach (Question::where('competency', $c)->with('options')->orderBy('id')->get() as $i => $q) {
            $ok = $i < ($correctPerCompetency[$c] ?? 0);
            $attempt->answers()->create(['question_id' => $q->id, 'question_option_id' => $q->options->firstWhere('is_correct', $ok)->id, 'is_correct' => $ok]);
        }
    }
}

function exportCsv(string $query = ''): array
{
    $res = test()->actingAs(test()->admin, 'sanctum')->get('/api/v1/admin/exports/evaluation'.$query)->assertOk();
    expect($res->headers->get('Content-Type'))->toContain('text/csv');
    expect($res->headers->get('Content-Disposition'))->toMatch('/attachment; filename="?evaluasi-konsumencerdas-\d{4}-\d{2}-\d{2}\.csv"?/');
    $body = $res->streamedContent();

    return [$body, array_map('str_getcsv', preg_split('/\r?\n/', trim(substr($body, 3))))];
}

it('exports one row per completed participant with competency scores and no personal data', function () {
    $rina = User::factory()->create(['email' => 'rina@mail.test', 'name' => 'Rina Lestari']);
    attemptWith($rina, 'pre', ['toko_berisiko' => 2, 'ulasan_palsu' => 2, 'hak_konsumen' => 3, 'langkah_komplain' => 2], 50.0);
    attemptWith($rina, 'post', ['toko_berisiko' => 4, 'ulasan_palsu' => 4, 'hak_konsumen' => 3, 'langkah_komplain' => 3], 77.78, 0.5556);
    SusResponse::create(['user_id' => $rina->id, 'q1' => 4, 'q2' => 2, 'q3' => 4, 'q4' => 2, 'q5' => 4, 'q6' => 2, 'q7' => 4, 'q8' => 2, 'q9' => 4, 'q10' => 2, 'sus_score' => 75]);
    attemptWith(User::factory()->create(), 'pre', [], 0.0); // pre only: excluded by default

    [$body, $rows] = exportCsv();
    expect(substr($body, 0, 3))->toBe("\xEF\xBB\xBF");
    expect($rows[0])->toBe(['user_id', 'pre_score', 'post_score', 'n_gain', 'n_gain_category', 'sus_score', 'pre_toko_berisiko', 'post_toko_berisiko', 'pre_ulasan_palsu', 'post_ulasan_palsu', 'pre_hak_konsumen', 'post_hak_konsumen', 'pre_langkah_komplain', 'post_langkah_komplain']);
    expect($rows)->toHaveCount(2);
    expect($rows[1])->toBe([(string) $rina->id, '50.00', '77.78', '0.5556', 'sedang', '75.00', '40.00', '80.00', '40.00', '80.00', '75.00', '75.00', '50.00', '75.00']);
    expect($body)->not->toContain('rina@mail.test')->not->toContain('Rina Lestari');
});

it('leaves N-gain empty when the pre-test was 100 and can include pre-only participants', function () {
    $u = User::factory()->create();
    attemptWith($u, 'pre', ['toko_berisiko' => 5, 'ulasan_palsu' => 5, 'hak_konsumen' => 4, 'langkah_komplain' => 4], 100.0);
    attemptWith($u, 'post', ['toko_berisiko' => 5, 'ulasan_palsu' => 5, 'hak_konsumen' => 4, 'langkah_komplain' => 4], 100.0, null);
    attemptWith(User::factory()->create(), 'pre', [], 0.0);

    [, $rows] = exportCsv();
    expect($rows[1][3])->toBe('')->and($rows[1][4])->toBe('')->and($rows[1][5])->toBe('');

    [, $all] = exportCsv('?completed_only=false');
    expect($all)->toHaveCount(3);
    expect($all[2][2])->toBe(''); // no post score yet
});

it('forbids regular users', function () {
    $this->actingAs(User::factory()->create(), 'sanctum')->get('/api/v1/admin/exports/evaluation')->assertForbidden();
});

it('leaves admin dry runs out of the research export', function () {
    $admin = User::factory()->admin()->create();
    attemptWith($admin, 'pre', [], 0.0);
    attemptWith($admin, 'post', [], 0.0);
    [, $rows] = exportCsv('?completed_only=false');
    expect($rows)->toHaveCount(1); // header only
});

function itemsCsv(string $query): array
{
    $res = test()->actingAs(test()->admin, 'sanctum')->get('/api/v1/admin/exports/items'.$query)->assertOk();
    expect($res->headers->get('Content-Type'))->toContain('text/csv');
    $body = $res->streamedContent();

    return [$res->headers->get('Content-Disposition'), array_map('str_getcsv', preg_split('/\r?\n/', trim(substr($body, 3))))];
}

it('exports one 0/1 row per participant and one column per question, in the instrumen.py format', function () {
    $a = User::factory()->create(['email' => 'a@mail.test']);
    $b = User::factory()->create();
    attemptWith($a, 'pre', ['toko_berisiko' => 5, 'ulasan_palsu' => 5, 'hak_konsumen' => 4, 'langkah_komplain' => 4], 100);
    attemptWith($b, 'pre', [], 0);
    attemptWith($b, 'post', ['toko_berisiko' => 1], 5.56);
    attemptWith($this->admin, 'pre', [], 0); // dry run: never exported

    [$disposition, $rows] = itemsCsv('?type=pre');
    $ids = Question::orderBy('id')->pluck('id');
    expect($disposition)->toMatch('/filename="?butir-pre-\d{4}-\d{2}-\d{2}\.csv"?/')
        ->and($rows[0])->toBe(['peserta', ...$ids->map(fn ($id) => "Q{$id}")->all()])
        ->and($rows)->toHaveCount(3)
        ->and($rows[1])->toBe([(string) $a->id, ...array_fill(0, 18, '1')])
        ->and($rows[2])->toBe([(string) $b->id, ...array_fill(0, 18, '0')]);
    expect(implode("\n", array_merge(...$rows)))->not->toContain('a@mail.test');
    expect(itemsCsv('?type=post')[1])->toHaveCount(2);
});

it('keeps only questions every exported attempt answered, so the matrix has no gaps', function () {
    $u = User::factory()->create();
    attemptWith($u, 'pre', [], 0);
    $first = Question::orderBy('id')->first();
    TestAnswer::where('question_id', $first->id)->delete(); // as if the question was added after this attempt
    attemptWith(User::factory()->create(), 'pre', [], 0);
    expect(itemsCsv('?type=pre')[1][0])->not->toContain("Q{$first->id}")->toHaveCount(18);
});

it('filters item rows by submission date and validates the query', function () {
    $old = User::factory()->create();
    attemptWith($old, 'pre', [], 0);
    TestAttempt::where('user_id', $old->id)->update(['submitted_at' => '2026-01-10 10:00:00']);
    attemptWith(User::factory()->create(), 'pre', [], 0);

    expect(itemsCsv('?type=pre&to=2026-01-31')[1])->toHaveCount(2)
        ->and(itemsCsv('?type=pre&from=2026-02-01')[1])->toHaveCount(2);
    $admin = test()->actingAs($this->admin, 'sanctum');
    $admin->getJson('/api/v1/admin/exports/items')->assertUnprocessable()->assertJsonValidationErrors('type');
    $admin->getJson('/api/v1/admin/exports/items?type=pre&from=2026-03-01&to=2026-02-01')->assertUnprocessable()->assertJsonValidationErrors('to');
    $this->actingAs(User::factory()->create(), 'sanctum')->getJson('/api/v1/admin/exports/items?type=pre')->assertForbidden();
});
