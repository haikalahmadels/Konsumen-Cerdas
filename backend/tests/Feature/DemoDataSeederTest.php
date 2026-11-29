<?php

use App\Models\Assessment;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\IndicatorSeeder;
use Database\Seeders\MasterSeeder;
use Database\Seeders\ModuleSeeder;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->seed([MasterSeeder::class, ModuleSeeder::class, IndicatorSeeder::class]);
    Carbon::setTestNow('2026-11-29 10:00:00');
});

afterEach(fn () => Carbon::setTestNow());

it('seeds 150 anonymous, flagged demo assessments over the last 6 months', function () {
    $this->seed(DemoDataSeeder::class);
    $seed = Assessment::where('is_seed', true);
    expect($seed->count())->toBe(150)
        ->and((clone $seed)->whereNotNull('user_id')->count())->toBe(0)
        ->and((clone $seed)->whereNotNull('store_name')->count())->toBe(0)
        ->and((clone $seed)->where('created_at', '<', now()->subMonths(6)->startOfDay())->count())->toBe(0)
        ->and(Assessment::where('is_seed', true)->first()->answers()->count())->toBe(6);
    // every level is represented so the dashboard is not lopsided
    expect(Assessment::where('is_seed', true)->distinct()->pluck('risk_level')->sort()->values()->all())->toBe(['rendah', 'sedang', 'tinggi']);
});

it('is deterministic and replaces only seed rows on rerun', function () {
    $real = Assessment::create(['platform_id' => 1, 'product_category_id' => 1, 'total_score' => 10, 'risk_level' => 'rendah']);
    $this->seed(DemoDataSeeder::class);
    $first = Assessment::where('is_seed', true)->orderBy('created_at')->pluck('total_score')->all();
    $this->seed(DemoDataSeeder::class);
    expect(Assessment::where('is_seed', true)->count())->toBe(150)
        ->and(Assessment::where('is_seed', true)->orderBy('created_at')->pluck('total_score')->all())->toBe($first)
        ->and(Assessment::find($real->id))->not->toBeNull();
});
