<?php

use App\Models\IndicatorOption;
use App\Models\RiskIndicator;
use Database\Seeders\IndicatorSeeder;

beforeEach(fn () => $this->seed(IndicatorSeeder::class));

function keysDeep(array $a): array
{
    $keys = [];
    foreach ($a as $k => $v) {
        if (is_string($k)) {
            $keys[] = $k;
        }
        if (is_array($v)) {
            $keys = [...$keys, ...keysDeep($v)];
        }
    }

    return $keys;
}

it('seeds 6 indicators and 22 options with weights summing to 1', function () {
    expect(RiskIndicator::count())->toBe(6);
    expect(IndicatorOption::count())->toBe(22);
    expect(round((float) RiskIndicator::sum('weight'), 4))->toBe(1.0);
    $this->seed(IndicatorSeeder::class);
    expect(IndicatorOption::count())->toBe(22);
});

it('lists active indicators with options in order and no scoring internals', function () {
    $data = $this->getJson('/api/v1/risk-indicators')->assertOk()->json('data');
    expect(array_column($data, 'code'))->toBe(['I1', 'I2', 'I3', 'I4', 'I5', 'I6']);
    $i5 = $data[4];
    expect(array_column($i5['options'], 'label'))->toBe([
        'Wajar',
        'Sedikit di bawah pasar (≤ 20%)',
        'Cukup jauh di bawah pasar (21–40%)',
        'Jauh di bawah pasar (> 40%)',
    ]);
    expect(array_intersect(keysDeep($data), ['weight', 'risk_value', 'explanation', 'red_flag_key']))->toBe([]);
});

it('hides inactive indicators and soft-deleted options', function () {
    RiskIndicator::where('code', 'I6')->update(['is_active' => false]);
    IndicatorOption::where('label', 'COD')->first()->delete();
    $data = $this->getJson('/api/v1/risk-indicators')->json('data');
    expect(array_column($data, 'code'))->not->toContain('I6');
    expect(array_column($data[3]['options'], 'label'))->not->toContain('COD');
});
