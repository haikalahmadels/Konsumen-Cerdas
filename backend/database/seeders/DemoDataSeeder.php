<?php

namespace Database\Seeders;

use App\Models\Assessment;
use App\Models\CommunityReport;
use App\Models\FraudMode;
use App\Models\Platform;
use App\Models\ProductCategory;
use App\Models\RiskIndicator;
use App\Models\User;
use App\Services\RiskScoringService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// ERD §9: example data so the dashboard is not empty. Every row is is_seed = 1, anonymous, without a store name,
// and can be hidden with ?real_only=true. The same holds for the example community reports.
class DemoDataSeeder extends Seeder
{
    private const COUNT = 150;

    private const REPORTS = 40;

    public function run(RiskScoringService $scoring): void
    {
        mt_srand(2026); // same data on every run

        DB::transaction(function () use ($scoring) {
            Assessment::where('is_seed', true)->delete(); // seed rows only; answers cascade

            $indicators = RiskIndicator::active()->with('options')->get();
            $platforms = Platform::pluck('id')->all();
            $categories = ProductCategory::pluck('id')->all();
            $days = (int) now()->subMonths(6)->startOfDay()->diffInDays(now());

            for ($n = 0; $n < self::COUNT; $n++) {
                // profile mix ≈ 40% safe / 30% mixed / 30% risky, so every level shows up
                $roll = mt_rand(1, 100);
                $profile = $roll <= 40 ? 'safe' : ($roll <= 70 ? 'mixed' : 'risky');

                $rows = $indicators->map(function ($i) use ($profile) {
                    $sorted = $i->options->sortBy('risk_value')->values();
                    $option = match ($profile) {
                        'safe' => $sorted[mt_rand(0, min(1, $sorted->count() - 1))],
                        'risky' => $sorted[mt_rand(max(0, $sorted->count() - 2), $sorted->count() - 1)],
                        default => $sorted[mt_rand(0, $sorted->count() - 1)],
                    };

                    return ['indicator' => $i, 'option' => $option];
                });

                $result = $scoring->score($rows->map(fn ($r) => [
                    'weight' => $r['indicator']->weight, 'risk_value' => $r['option']->risk_value, 'red_flag_key' => $r['option']->red_flag_key,
                ])->all());

                $at = now()->subDays(mt_rand(0, $days))->setTime(mt_rand(7, 22), mt_rand(0, 59))->min(now()); // never in the future
                // uuid set here: DatabaseSeeder runs WithoutModelEvents, so Assessment's creating hook does not fire
                $assessment = Assessment::forceCreate([
                    'uuid' => (string) Str::uuid(),
                    'platform_id' => $platforms[mt_rand(0, count($platforms) - 1)],
                    'product_category_id' => $categories[mt_rand(0, count($categories) - 1)],
                    'total_score' => $result['total_score'],
                    'risk_level' => $result['risk_level'],
                    'is_overridden' => $result['is_overridden'],
                    'is_seed' => true,
                ]);
                $assessment->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
                $assessment->answers()->createMany($rows->map(fn ($r) => [
                    'risk_indicator_id' => $r['indicator']->id,
                    'indicator_option_id' => $r['option']->id,
                    'weight_snapshot' => $r['indicator']->weight,
                    'risk_value_snapshot' => $r['option']->risk_value,
                    'weighted_score' => round($r['indicator']->weight * $r['option']->risk_value, 2),
                ])->all());
            }

            $this->seedReports($platforms, $categories, $days);
        });
    }

    // ±40 example reports (ERD §9): anonymous (no store name), filed by an admin so they never count as research
    // participants, ~75% approved so the public fraud-mode chart has data.
    private function seedReports(array $platforms, array $categories, int $days): void
    {
        CommunityReport::where('is_seed', true)->delete();
        $admin = User::where('role', 'admin')->orderBy('id')->value('id');
        $modes = FraudMode::pluck('id', 'name');
        if (! $admin || $modes->isEmpty()) {
            return; // AdminSeeder and MasterSeeder run first in DatabaseSeeder
        }

        for ($n = 0; $n < self::REPORTS; $n++) {
            $mode = $modes->keys()[mt_rand(0, $modes->count() - 1)];
            $at = now()->subDays(mt_rand(0, $days))->setTime(mt_rand(7, 22), mt_rand(0, 59))->min(now());
            CommunityReport::forceCreate([
                'user_id' => $admin,
                'platform_id' => $platforms[mt_rand(0, count($platforms) - 1)],
                'product_category_id' => $categories[mt_rand(0, count($categories) - 1)],
                'fraud_mode_id' => $modes[$mode],
                'chronology' => "Contoh laporan: {$mode}. Data contoh untuk dashboard, bukan kejadian nyata.",
                'loss_amount' => mt_rand(0, 3) ? mt_rand(5, 400) * 5000 : null,
                'status' => mt_rand(1, 100) <= 75 ? 'approved' : (mt_rand(0, 1) ? 'pending' : 'rejected'),
                'is_seed' => true,
                'created_at' => $at,
                'updated_at' => $at,
            ]);
        }
    }
}
