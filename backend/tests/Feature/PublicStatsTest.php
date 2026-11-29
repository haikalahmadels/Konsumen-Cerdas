<?php

use App\Models\Assessment;
use App\Models\CommunityReport;
use App\Models\FraudMode;
use App\Models\Platform;
use App\Models\ProductCategory;
use App\Models\RiskIndicator;
use App\Models\User;
use Database\Seeders\IndicatorSeeder;
use Database\Seeders\MasterSeeder;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->seed([MasterSeeder::class, IndicatorSeeder::class]);
    Carbon::setTestNow('2026-11-29 10:00:00');
});

afterEach(fn () => Carbon::setTestNow());

// Assessment with one answer per indicator; $high lists indicator codes answered with a value >= 50.
function makeAssessment(string $at, string $level, float $score, string $category = 'Fashion', array $high = [], bool $seed = false, string $store = 'Toko Rahasia'): void
{
    $a = Assessment::create([
        'platform_id' => Platform::value('id'),
        'product_category_id' => ProductCategory::where('name', $category)->value('id'),
        'store_name' => $store,
        'total_score' => $score,
        'risk_level' => $level,
        'is_seed' => $seed,
    ]);
    $a->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
    foreach (RiskIndicator::with('options')->get() as $i) {
        $option = in_array($i->code, $high) ? $i->options->sortByDesc('risk_value')->first() : $i->options->first();
        $a->answers()->create([
            'risk_indicator_id' => $i->id, 'indicator_option_id' => $option->id,
            'weight_snapshot' => $i->weight, 'risk_value_snapshot' => $option->risk_value,
            'weighted_score' => round($i->weight * $option->risk_value, 2),
        ]);
    }
}

function stats(string $query = '')
{
    return test()->getJson('/api/v1/stats'.$query);
}

it('summarises the default last 6 months exactly in the API.md shape', function () {
    makeAssessment('2026-11-10 09:00:00', 'tinggi', 72, 'Elektronik & gadget', ['I4', 'I6']);
    makeAssessment('2026-10-05 09:00:00', 'rendah', 10, 'Fashion');
    makeAssessment('2026-04-01 09:00:00', 'sedang', 40); // older than 6 months: excluded

    $d = stats()->assertOk()->json('data');
    expect(array_keys($d))->toBe(['period', 'summary', 'risk_distribution', 'monthly_trend', 'top_fraud_modes', 'risky_categories', 'top_indicators', 'contains_seed_data']);
    expect($d['period'])->toBe(['from' => '2026-05-29', 'to' => '2026-11-29', 'real_only' => false]);
    expect($d['summary'])->toEqual(['total_assessments' => 2, 'approved_reports' => 0, 'high_risk_percentage' => 50.0]);
    expect($d['risk_distribution'])->toBe([
        ['risk_level' => 'rendah', 'count' => 1], ['risk_level' => 'sedang', 'count' => 0], ['risk_level' => 'tinggi', 'count' => 1],
    ]);
    expect(array_column($d['monthly_trend'], 'month'))->toBe(['2026-05', '2026-06', '2026-07', '2026-08', '2026-09', '2026-10', '2026-11']);
    expect(end($d['monthly_trend']))->toBe(['month' => '2026-11', 'assessments' => 1, 'reports' => 0]);
    expect($d['top_fraud_modes'])->toBe([]);
});

it('counts a late-evening assessment in its own local month and day', function () {
    makeAssessment('2026-11-30 23:30:00', 'rendah', 5);
    Carbon::setTestNow('2026-12-01 08:00:00');
    $d = stats('?from=2026-11-01&to=2026-11-30')->assertOk()->json('data');
    expect($d['summary']['total_assessments'])->toBe(1)
        ->and($d['monthly_trend'])->toBe([['month' => '2026-11', 'assessments' => 1, 'reports' => 0]]);
});

it('ranks risky categories with at least 3 assessments and the most-flagged indicators', function () {
    foreach ([70, 60, 50] as $s) {
        makeAssessment('2026-11-0'.(1 + $s % 7).' 10:00:00', 'tinggi', $s, 'Elektronik & gadget', ['I4']);
    }
    foreach ([20, 30, 40] as $s) {
        makeAssessment('2026-11-15 10:00:00', 'rendah', $s, 'Fashion', ['I3', 'I4']);
    }
    makeAssessment('2026-11-16 10:00:00', 'tinggi', 99, 'Tiket & voucher', ['I3']); // only 1: not ranked

    $d = stats()->json('data');
    expect($d['risky_categories'])->toEqual([
        ['product_category' => 'Elektronik & gadget', 'avg_score' => 60.0, 'assessments' => 3],
        ['product_category' => 'Fashion', 'avg_score' => 30.0, 'assessments' => 3],
    ]);
    expect($d['top_indicators'][0])->toBe(['code' => 'I4', 'name' => 'Metode pembayaran', 'high_value_count' => 6])
        ->and($d['top_indicators'][1])->toBe(['code' => 'I3', 'name' => 'Pola ulasan', 'high_value_count' => 4]);
});

it('drops seed rows with real_only and reports whether seed data is shown', function () {
    makeAssessment('2026-11-10 09:00:00', 'tinggi', 80, seed: true);
    makeAssessment('2026-11-11 09:00:00', 'rendah', 10);

    expect(stats()->json('data.contains_seed_data'))->toBeTrue()
        ->and(stats()->json('data.summary.total_assessments'))->toBe(2);
    $real = stats('?real_only=true')->json('data');
    expect($real['contains_seed_data'])->toBeFalse()
        ->and($real['summary']['total_assessments'])->toBe(1)
        ->and($real['period']['real_only'])->toBeTrue();
});

it('never exposes store names or personal data', function () {
    makeAssessment('2026-11-10 09:00:00', 'tinggi', 80, store: 'Toko Rahasia');
    $raw = stats()->getContent();
    expect($raw)->not->toContain('Toko Rahasia')->not->toContain('store_name')->not->toContain('user_id')->not->toContain('@');
});

it('validates the date range', function (string $query, string $field) {
    stats($query)->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'reversed' => ['?from=2026-11-10&to=2026-11-01', 'to'],
    'malformed' => ['?from=10-11-2026', 'from'],
    'over 24 months' => ['?from=2024-01-01&to=2026-11-01', 'from'],
]);

it('defaults from to six months before an explicit to', function () {
    expect(stats('?to=2026-03-31')->assertOk()->json('data.period.from'))->toBe('2025-09-30');
});

function makeReport(string $at, string $status, string $mode = 'Barang tidak dikirim', bool $seed = false): void
{
    $r = CommunityReport::forceCreate([
        'user_id' => User::factory()->create()->id, 'platform_id' => Platform::value('id'), 'product_category_id' => ProductCategory::value('id'),
        'fraud_mode_id' => FraudMode::where('name', $mode)->value('id'), 'store_name' => 'Toko Terlapor', 'chronology' => str_repeat('Kronologi. ', 4),
        'status' => $status, 'is_seed' => $seed,
    ]);
    $r->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
}

it('counts only approved reports in the summary, trend and fraud modes', function () {
    makeReport('2026-11-10 09:00:00', 'approved', 'Transfer di luar platform');
    makeReport('2026-11-12 09:00:00', 'approved', 'Transfer di luar platform');
    makeReport('2026-10-03 09:00:00', 'approved');
    makeReport('2026-11-11 09:00:00', 'pending');
    makeReport('2026-11-11 09:00:00', 'rejected');
    makeReport('2026-04-01 09:00:00', 'approved'); // outside the period

    $d = stats()->json('data');
    expect($d['summary']['approved_reports'])->toBe(3)
        ->and(end($d['monthly_trend'])['reports'])->toBe(2)
        ->and($d['monthly_trend'][5]['reports'])->toBe(1)
        ->and($d['top_fraud_modes'])->toBe([
            ['fraud_mode' => 'Transfer di luar platform', 'count' => 2],
            ['fraud_mode' => 'Barang tidak dikirim', 'count' => 1],
        ]);
    expect(stats()->getContent())->not->toContain('Toko Terlapor');
});

it('drops seed reports with real_only', function () {
    makeReport('2026-11-10 09:00:00', 'approved', seed: true);
    makeReport('2026-11-11 09:00:00', 'approved');
    expect(stats()->json('data.summary.approved_reports'))->toBe(2)
        ->and(stats()->json('data.contains_seed_data'))->toBeTrue();
    $real = stats('?real_only=true')->json('data');
    expect($real['summary']['approved_reports'])->toBe(1)->and($real['top_fraud_modes'][0]['count'])->toBe(1);
});
