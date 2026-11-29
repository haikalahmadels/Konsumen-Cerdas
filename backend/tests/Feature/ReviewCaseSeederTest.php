<?php

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\ReviewCase;
use App\Support\RedFlags;
use Database\Seeders\ModuleSeeder;
use Database\Seeders\QuestionSeeder;
use Database\Seeders\ReviewCaseSeeder;

beforeEach(fn () => $this->seed([ModuleSeeder::class, QuestionSeeder::class, ReviewCaseSeeder::class]));

$median = function (array $values): float {
    sort($values);
    $n = count($values);

    return $n % 2 ? $values[intdiv($n, 2)] : ($values[$n / 2 - 1] + $values[$n / 2]) / 2;
};

it('seeds 30 active cases, half fake, with valid flags, explanation and module', function () {
    expect(ReviewCase::active()->count())->toBe(30)
        ->and(ReviewCase::where('is_fake', true)->count())->toBe(15);
    foreach (ReviewCase::all() as $c) {
        expect($c->explanation)->not->toBeEmpty()->and($c->edu_module_id)->not->toBeNull()
            ->and($c->rating)->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(5);
        if ($c->is_fake) {
            expect($c->red_flags)->not->toBeEmpty();
            expect(array_diff($c->red_flags, RedFlags::tags()))->toBe([]);
        } else {
            expect($c->red_flags ?? [])->toBe([]);
        }
    }
});

it('is idempotent', function () {
    $this->seed(ReviewCaseSeeder::class);
    expect(ReviewCase::count())->toBe(30);
});

it('gives no surface cue for the answer', function () use ($median) {
    $len = fn (bool $fake) => ReviewCase::where('is_fake', $fake)->get()->map(fn ($c) => mb_strlen($c->review_text))->all();
    [$fake, $real] = [$median($len(true)), $median($len(false))];
    expect(abs($fake - $real) / max($fake, $real))->toBeLessThanOrEqual(0.25);

    foreach ([true, false] as $isFake) {
        $group = ReviewCase::where('is_fake', $isFake)->get();
        expect($group->where('rating', 5)->count())->toBeGreaterThanOrEqual(3);
        expect($group->filter(fn ($c) => str_contains($c->review_text, '!'))->count())->toBeGreaterThanOrEqual(3);
        expect($group->where('rating', '<=', 3)->count())->toBeGreaterThanOrEqual(2);
    }
    // fake reviews are not all generic: some name a concrete detail and lean on other flags
    expect(ReviewCase::where('is_fake', true)->get()->filter(fn ($c) => ! in_array('tanpa_detail_produk', $c->red_flags))->count())->toBeGreaterThanOrEqual(3);
});

it('does not reuse any text from the pre/post-test bank', function () {
    $words = fn (string $t) => preg_split('/\s+/', trim(preg_replace('/[^\p{L}\p{N}\s]/u', ' ', mb_strtolower($t))));
    $runs = function (string $t) use ($words) {
        $w = $words($t);
        $out = [];
        for ($i = 0; $i + 8 <= count($w); $i++) {
            $out[] = implode(' ', array_slice($w, $i, 8));
        }

        return $out;
    };
    $testRuns = collect(Question::all())->flatMap(fn ($q) => [...$runs($q->case_content ?? ''), ...$runs($q->question_text)])
        ->merge(QuestionOption::pluck('option_text')->flatMap($runs))->flip();

    foreach (ReviewCase::all() as $c) {
        $shared = collect($runs($c->review_text))->filter(fn ($r) => $testRuns->has($r));
        expect($shared->all())->toBe([], "Case #{$c->id} reuses test text");
    }
    expect(ReviewCase::where('product_name', 'like', '%Earbuds X2%')->exists())->toBeFalse();
});
