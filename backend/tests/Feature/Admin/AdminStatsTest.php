<?php

use App\Models\CommunityReport;
use App\Models\Question;
use App\Models\ReviewAttempt;
use App\Models\ReviewCase;
use App\Models\SusResponse;
use App\Models\TestAttempt;
use App\Models\User;
use Database\Seeders\MasterSeeder;
use Database\Seeders\ModuleSeeder;
use Database\Seeders\QuestionSeeder;
use Database\Seeders\ReviewCaseSeeder;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->seed(QuestionSeeder::class);
    Carbon::setTestNow('2026-11-29 10:00:00');
    $this->admin = User::factory()->admin()->create();
});

afterEach(fn () => Carbon::setTestNow());

// Attempt where the first $correct[competency] questions are right; score/gain given explicitly.
function evalAttempt(User $user, string $type, array $correct, float $score, ?float $gain = null): void
{
    $attempt = TestAttempt::create(['user_id' => $user->id, 'type' => $type, 'question_order' => [], 'score' => $score, 'n_gain' => $gain, 'started_at' => now(), 'submitted_at' => now()]);
    foreach (Question::COMPETENCIES as $c) {
        foreach (Question::where('competency', $c)->with('options')->orderBy('id')->get() as $i => $q) {
            $ok = $i < ($correct[$c] ?? 0);
            $attempt->answers()->create(['question_id' => $q->id, 'question_option_id' => $q->options->firstWhere('is_correct', $ok)->id, 'is_correct' => $ok]);
        }
    }
}

function sus(User $user, float $score): void
{
    SusResponse::create(['user_id' => $user->id, ...array_combine(array_map(fn ($i) => "q{$i}", range(1, 10)), array_fill(0, 10, 3)), 'sus_score' => $score]);
}

it('summarises the evaluation for participants only', function () {
    $a = User::factory()->create();
    evalAttempt($a, 'pre', ['toko_berisiko' => 2, 'ulasan_palsu' => 2, 'hak_konsumen' => 2, 'langkah_komplain' => 2], 50.0);
    evalAttempt($a, 'post', ['toko_berisiko' => 4, 'ulasan_palsu' => 4, 'hak_konsumen' => 3, 'langkah_komplain' => 3], 80.0, 0.6);
    sus($a, 80);

    $b = User::factory()->create(); // pre = 100: gain undefined
    evalAttempt($b, 'pre', ['toko_berisiko' => 5, 'ulasan_palsu' => 5, 'hak_konsumen' => 4, 'langkah_komplain' => 4], 100.0);
    evalAttempt($b, 'post', ['toko_berisiko' => 5, 'ulasan_palsu' => 5, 'hak_konsumen' => 4, 'langkah_komplain' => 4], 100.0, null);
    sus($b, 70);

    $c = User::factory()->create(); // pre only
    evalAttempt($c, 'pre', [], 0.0);

    User::factory()->create(); // registered, nothing done

    evalAttempt($this->admin, 'pre', [], 0.0); // admin dry run: ignored
    evalAttempt($this->admin, 'post', [], 100.0, 1.0);

    $e = $this->actingAs($this->admin, 'sanctum')->getJson('/api/v1/admin/stats')->assertOk()->json('data.evaluation');
    expect($e['participants'])->toBe(['registered' => 4, 'pretest_done' => 3, 'posttest_done' => 2, 'sus_done' => 2]);
    expect($e['avg_pretest'])->toEqual(50.0)   // (50 + 100 + 0) / 3
        ->and($e['avg_posttest'])->toEqual(90.0)  // (80 + 100) / 2
        ->and($e['avg_n_gain'])->toEqual(0.6)     // only a's gain; b's is undefined
        ->and($e['avg_sus'])->toEqual(75.0);
    expect($e['n_gain_distribution'])->toBe([
        ['category' => 'tinggi', 'count' => 0], ['category' => 'sedang', 'count' => 1], ['category' => 'rendah', 'count' => 0],
    ]);
    // toko_berisiko pre: a 40, b 100, c 0 → 46.67; post: a 80, b 100 → 90
    expect($e['by_competency'][0])->toEqual(['competency' => 'toko_berisiko', 'avg_pre' => 46.67, 'avg_post' => 90.0]);
});

it('compares the same participants: a cohort in range keeps its earlier pre-test', function () {
    $a = User::factory()->create();
    Carbon::setTestNow('2026-07-01 10:00:00');
    evalAttempt($a, 'pre', [], 40.0);
    Carbon::setTestNow('2026-10-15 10:00:00');
    evalAttempt($a, 'post', [], 70.0, 0.5);
    Carbon::setTestNow('2026-11-29 10:00:00');

    $e = $this->actingAs($this->admin, 'sanctum')->getJson('/api/v1/admin/stats?from=2026-09-01&to=2026-11-29')->json('data.evaluation');
    expect($e['participants']['pretest_done'])->toBe(1)->and($e['participants']['posttest_done'])->toBe(1)
        ->and($e['avg_pretest'])->toEqual(40.0)->and($e['avg_posttest'])->toEqual(70.0);
});

it('counts all pending reports and shows an empty simulation panel', function () {
    $this->seed(MasterSeeder::class);
    foreach (['pending', 'pending', 'approved'] as $status) {
        $r = CommunityReport::forceCreate(['user_id' => $this->admin->id, 'platform_id' => 1, 'product_category_id' => 1, 'fraud_mode_id' => 1, 'chronology' => str_repeat('x', 30), 'status' => $status]);
        $r->forceFill(['created_at' => '2020-01-01 00:00:00'])->save(); // outside any range: pending counts regardless
    }
    $d = $this->actingAs($this->admin, 'sanctum')->getJson('/api/v1/admin/stats')->assertOk()->json('data');
    expect($d['moderation'])->toBe(['pending_reports' => 2])
        ->and($d['simulation'])->toBe(['sessions_finished' => 0, 'avg_accuracy' => null, 'most_missed_red_flags' => []]);
    expect($d['evaluation']['avg_pretest'])->toBeNull()->and($d['evaluation']['avg_n_gain'])->toBeNull();
});

it('summarises finished simulation sessions of participants', function () {
    $this->seed([ModuleSeeder::class, ReviewCaseSeeder::class]);
    $fakes = ReviewCase::where('is_fake', true)->get();
    $session = function (?User $user, int $correct, array $wrongCases, bool $finished = true) {
        $a = ReviewAttempt::create(['user_id' => $user?->id, 'total_items' => 10, 'correct_count' => $correct, 'started_at' => now(), 'finished_at' => $finished ? now() : null]);
        foreach ($wrongCases as $i => $c) {
            $a->items()->create(['review_case_id' => $c->id, 'position' => $i + 1, 'answer_is_fake' => false, 'is_correct' => false]);
        }
    };
    $session(User::factory()->create(), 8, [$fakes[0], $fakes[1]]);
    $session(User::factory()->create(), 6, [$fakes[0]]);
    $session(User::factory()->create(), 2, [$fakes[2]], finished: false); // unfinished: ignored
    $session(null, 0, [$fakes[3]]);                                       // guest: ignored
    $session($this->admin, 10, [$fakes[4]]);                              // admin: ignored

    $sim = $this->actingAs($this->admin, 'sanctum')->getJson('/api/v1/admin/stats')->json('data.simulation');
    expect($sim['sessions_finished'])->toBe(2)->and($sim['avg_accuracy'])->toEqual(70.0);
    $expected = collect([...$fakes[0]->red_flags, ...$fakes[1]->red_flags, ...$fakes[0]->red_flags])->countBy()->sortDesc();
    expect($sim['most_missed_red_flags'][0])->toMatchArray(['tag' => $expected->keys()->first(), 'missed' => $expected->first()])
        ->and(count($sim['most_missed_red_flags']))->toBeLessThanOrEqual(5);
});

it('forbids regular users', function () {
    $this->actingAs(User::factory()->create(), 'sanctum')->getJson('/api/v1/admin/stats')->assertForbidden();
});
