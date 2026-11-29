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
