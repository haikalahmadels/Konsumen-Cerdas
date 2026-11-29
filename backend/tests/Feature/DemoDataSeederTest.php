<?php

use App\Models\Assessment;
use App\Models\CommunityReport;
use App\Models\User;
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

it('seeds 40 anonymous demo reports from an admin and keeps real reports on rerun', function () {
    $admin = User::factory()->admin()->create();
    $real = CommunityReport::forceCreate(['user_id' => $admin->id, 'platform_id' => 1, 'product_category_id' => 1, 'fraud_mode_id' => 1, 'chronology' => str_repeat('x', 30)]);
    $this->seed(DemoDataSeeder::class);
    $this->seed(DemoDataSeeder::class);
    $seed = fn () => CommunityReport::where('is_seed', true);
    expect($seed()->count())->toBe(40)
        ->and($seed()->whereNotNull('store_name')->count())->toBe(0)
        ->and($seed()->where('user_id', '!=', $admin->id)->count())->toBe(0)
        ->and($seed()->where('status', 'approved')->count())->toBeGreaterThanOrEqual(25)
        ->and($seed()->where('created_at', '>', now())->count())->toBe(0)
        ->and(CommunityReport::find($real->id))->not->toBeNull();
});
