<?php

namespace App\Services;

use App\Models\Assessment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// Aggregates for GET /stats (API.md §11.1). Never returns per-assessment rows, store names or user ids.
class DashboardService
{
    // Short indicator names for charts (labels only; not stored).
    private const INDICATOR_NAMES = [
        'I1' => 'Usia toko', 'I2' => 'Kontak & alamat', 'I3' => 'Pola ulasan',
        'I4' => 'Metode pembayaran', 'I5' => 'Kewajaran harga', 'I6' => 'Ajakan di luar platform',
    ];

    private const MIN_CATEGORY_ASSESSMENTS = 3; // fewer is noise

    public function publicStats(Carbon $from, Carbon $to, bool $realOnly): array
    {
        $base = fn (): Builder => Assessment::query()
            ->whereBetween('assessments.created_at', [$from, $to])
            ->when($realOnly, fn ($q) => $q->where('assessments.is_seed', false));

        $byLevel = $base()->selectRaw('risk_level, count(*) as n')->groupBy('risk_level')->pluck('n', 'risk_level');
        $total = (int) $byLevel->sum();

        return [
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'real_only' => $realOnly],
            'summary' => [
                'total_assessments' => $total,
                'approved_reports' => 0, // shortcut: F7 adds community_reports; count approved ones there
                'high_risk_percentage' => $total ? round(($byLevel['tinggi'] ?? 0) / $total * 100, 1) : 0.0,
            ],
            'risk_distribution' => collect(['rendah', 'sedang', 'tinggi'])
                ->map(fn ($l) => ['risk_level' => $l, 'count' => (int) ($byLevel[$l] ?? 0)])->all(),
            'monthly_trend' => $this->monthlyTrend($base(), $from, $to),
            'top_fraud_modes' => [], // F7 fills this from approved community_reports
            'risky_categories' => $base()
                ->join('product_categories', 'product_categories.id', '=', 'assessments.product_category_id')
                ->selectRaw('product_categories.name as product_category, avg(assessments.total_score) as avg_score, count(*) as n')
                ->groupBy('product_categories.name')
                ->havingRaw('count(*) >= ?', [self::MIN_CATEGORY_ASSESSMENTS])
                ->orderByDesc('avg_score')->limit(5)->get()
                ->map(fn ($r) => ['product_category' => $r->product_category, 'avg_score' => round((float) $r->avg_score, 1), 'assessments' => (int) $r->n])
                ->all(),
            'top_indicators' => DB::table('assessment_answers')
                ->join('assessments', 'assessments.id', '=', 'assessment_answers.assessment_id')
                ->join('risk_indicators', 'risk_indicators.id', '=', 'assessment_answers.risk_indicator_id')
                ->whereBetween('assessments.created_at', [$from, $to])
                ->when($realOnly, fn ($q) => $q->where('assessments.is_seed', false))
                ->where('assessment_answers.risk_value_snapshot', '>=', 50)
                ->selectRaw('risk_indicators.code as code, count(*) as n')
                ->groupBy('risk_indicators.code')
                ->orderByDesc('n')->orderBy('risk_indicators.code')->get()
                ->map(fn ($r) => ['code' => $r->code, 'name' => self::INDICATOR_NAMES[$r->code] ?? $r->code, 'high_value_count' => (int) $r->n])
                ->all(),
            'contains_seed_data' => ! $realOnly && $base()->where('assessments.is_seed', true)->exists(),
        ];
    }

    // Months are bucketed in PHP from the stored local timestamps, so SQLite and MySQL agree.
    // shortcut: loads created_at for every assessment in range; fine for thousands, aggregate in SQL past ~100k rows.
    private function monthlyTrend(Builder $query, Carbon $from, Carbon $to): array
    {
        $counts = $query->pluck('assessments.created_at')->countBy(fn ($at) => Carbon::parse($at)->format('Y-m'));
        $months = [];
        for ($m = $from->copy()->startOfMonth(); $m->lte($to); $m->addMonth()) {
            $key = $m->format('Y-m');
            $months[] = ['month' => $key, 'assessments' => (int) ($counts[$key] ?? 0), 'reports' => 0];
        }

        return $months;
    }
}
