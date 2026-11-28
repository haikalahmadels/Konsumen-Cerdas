<?php

use App\Exceptions\WeightsSumInvalidException;
use App\Services\RiskScoringService;

const PRD_WEIGHTS = [0.15, 0.15, 0.20, 0.25, 0.15, 0.10];

// risk values in I1..I6 order; I4 carries personal_account at 100, I6 off_platform at 100
function answers(array $values, array $weights = PRD_WEIGHTS): array
{
    return array_map(fn ($w, $v, $i) => [
        'weight' => $w,
        'risk_value' => $v,
        'red_flag_key' => match (true) {
            $i === 3 && $v === 100 => 'personal_account',
            $i === 5 && $v === 100 => 'off_platform',
            default => null,
        },
    ], $weights, $values, array_keys($values));
}

beforeEach(fn () => $this->svc = new RiskScoringService);

it('maps scores to PRD bands', function (float $score, string $level) {
    expect($this->svc->levelFor($score))->toBe($level);
})->with([[0, 'rendah'], [30, 'rendah'], [30.01, 'sedang'], [60, 'sedang'], [60.01, 'tinggi'], [100, 'tinggi']]);

it('raises to tinggi when both red flags are present (API.md example)', function () {
    expect($this->svc->score(answers([0, 0, 0, 100, 0, 100])))->toBe([
        'total_score' => 35.0,
        'base_level' => 'sedang',
        'risk_level' => 'tinggi',
        'is_overridden' => true,
        'override_reason' => RiskScoringService::OVERRIDE_REASONS['both'],
    ]);
});

it('floors a lone personal-account transfer at sedang', function () {
    $r = $this->svc->score(answers([0, 0, 0, 100, 0, 0]));
    expect($r['total_score'])->toBe(25.0)
        ->and($r['base_level'])->toBe('rendah')
        ->and($r['risk_level'])->toBe('sedang')
        ->and($r['is_overridden'])->toBeTrue()
        ->and($r['override_reason'])->toBe(RiskScoringService::OVERRIDE_REASONS['personal_account']);
});

it('floors a lone off-platform invitation at sedang', function () {
    $r = $this->svc->score(answers([0, 0, 0, 0, 0, 100]));
    expect($r['total_score'])->toBe(10.0)
        ->and($r['risk_level'])->toBe('sedang')
        ->and($r['override_reason'])->toBe(RiskScoringService::OVERRIDE_REASONS['off_platform']);
});

it('does not mark an override when the score is already high enough', function () {
    $tinggi = $this->svc->score(answers([80, 80, 80, 60, 90, 100]));
    expect($tinggi['risk_level'])->toBe('tinggi')->and($tinggi['is_overridden'])->toBeFalse()->and($tinggi['override_reason'])->toBeNull();

    $sedang = $this->svc->score(answers([80, 80, 60, 20, 30, 100])); // 12+12+12+5+4.5+10 = 55.5
    expect($sedang['total_score'])->toBe(55.5)->and($sedang['risk_level'])->toBe('sedang')->and($sedang['is_overridden'])->toBeFalse();
});

it('rounds the score to 2 decimals', function () {
    $r = $this->svc->score(answers([50, 40, 60, 60, 0, 0], [0.1210, 0.1385, 0.2044, 0.2967, 0.1263, 0.1131]));
    expect($r['total_score'])->toBe(41.66)->and($r['risk_level'])->toBe('sedang');
});

it('accepts weights summing to 1 within ±0.0001', function () {
    $this->svc->assertWeightsValid(PRD_WEIGHTS);
    $this->svc->assertWeightsValid([0.5, 0.49995]);
    expect(true)->toBeTrue();
});

it('rejects weights that do not sum to 1', function () {
    $this->svc->assertWeightsValid([0.15, 0.15, 0.20, 0.25, 0.15, 0.11]);
})->throws(WeightsSumInvalidException::class);

it('counts distinct flag keys, not flagged answers', function () {
    $answers = answers([0, 0, 0, 100, 0, 0]);
    $answers[2]['red_flag_key'] = 'personal_account'; // admin tagged a second option with the same flag
    $r = $this->svc->score($answers);
    expect($r['risk_level'])->toBe('sedang')
        ->and($r['override_reason'])->toBe(RiskScoringService::OVERRIDE_REASONS['personal_account'])
        ->and($this->svc->reasonFor(['personal_account', 'personal_account']))->toBe(RiskScoringService::OVERRIDE_REASONS['personal_account'])
        ->and($this->svc->reasonFor(['off_platform', 'personal_account']))->toBe(RiskScoringService::OVERRIDE_REASONS['both'])
        ->and($this->svc->reasonFor([null]))->toBeNull();
});
