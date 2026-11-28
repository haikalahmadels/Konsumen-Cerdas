<?php

use App\Services\TestScoringService;

beforeEach(fn () => $this->svc = new TestScoringService);

it('scores correct answers out of 100 with 2 decimals', function () {
    expect($this->svc->score(14, 18))->toBe(77.78)
        ->and($this->svc->score(18, 18))->toBe(100.0)
        ->and($this->svc->score(0, 18))->toBe(0.0);
});

it('computes Hake N-gain per participant', function (float $pre, float $post, ?float $gain, ?string $category) {
    $g = $this->svc->nGain($pre, $post);
    expect($g)->toBe($gain)->and($this->svc->nGainCategory($g))->toBe($category);
})->with([
    'API.md example' => [50, 77.78, 0.5556, 'sedang'],
    'tinggi boundary' => [0, 70, 0.7, 'tinggi'],
    'sedang boundary' => [60, 72, 0.3, 'sedang'],
    'just below sedang' => [60, 71.96, 0.299, 'rendah'],
    'negative gain' => [40, 30, -0.1667, 'rendah'],
    'pre already 100' => [100, 100, null, null],
]);

it('scores SUS with odd value-1 and even 5-value, times 2.5', function () {
    expect($this->svc->susScore([4, 2, 4, 2, 4, 2, 4, 2, 4, 2]))->toBe(75.0)
        ->and($this->svc->susScore([5, 1, 5, 1, 5, 1, 5, 1, 5, 1]))->toBe(100.0)
        ->and($this->svc->susScore([1, 5, 1, 5, 1, 5, 1, 5, 1, 5]))->toBe(0.0)
        ->and($this->svc->susScore([3, 3, 3, 3, 3, 3, 3, 3, 3, 3]))->toBe(50.0);
});

it('breaks results down by competency', function () {
    $answers = [
        ['competency' => 'toko_berisiko', 'is_correct' => true],
        ['competency' => 'toko_berisiko', 'is_correct' => false],
        ['competency' => 'ulasan_palsu', 'is_correct' => true],
    ];
    expect($this->svc->competencyScores($answers))->toBe([
        'toko_berisiko' => ['correct' => 1, 'total' => 2, 'score' => 50.0],
        'ulasan_palsu' => ['correct' => 1, 'total' => 1, 'score' => 100.0],
        'hak_konsumen' => ['correct' => 0, 'total' => 0, 'score' => null],
        'langkah_komplain' => ['correct' => 0, 'total' => 0, 'score' => null],
    ]);
});
