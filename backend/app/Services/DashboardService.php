<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\CommunityReport;
use App\Models\Question;
use App\Models\ReviewAttempt;
use App\Models\ReviewAttemptItem;
use App\Models\SusResponse;
use App\Models\TestAttempt;
use App\Models\User;
use App\Support\RedFlags;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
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

    public function __construct(private TestScoringService $scoring) {}

    public function publicStats(Carbon $from, Carbon $to, bool $realOnly): array
    {
        $base = fn (): Builder => Assessment::query()
            ->whereBetween('assessments.created_at', [$from, $to])
            ->when($realOnly, fn ($q) => $q->where('assessments.is_seed', false));

        $byLevel = $base()->selectRaw('risk_level, count(*) as n')->groupBy('risk_level')->pluck('n', 'risk_level');
        $total = (int) $byLevel->sum();
        // only moderated-in reports count; store names are never selected
        $reports = fn (): Builder => CommunityReport::approved()
            ->whereBetween('community_reports.created_at', [$from, $to])
            ->when($realOnly, fn ($q) => $q->where('community_reports.is_seed', false));

        return [
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'real_only' => $realOnly],
            'summary' => [
                'total_assessments' => $total,
                'approved_reports' => $reports()->count(),
                'high_risk_percentage' => $total ? round(($byLevel['tinggi'] ?? 0) / $total * 100, 1) : 0.0,
            ],
            'risk_distribution' => collect(['rendah', 'sedang', 'tinggi'])
                ->map(fn ($l) => ['risk_level' => $l, 'count' => (int) ($byLevel[$l] ?? 0)])->all(),
            'monthly_trend' => $this->monthlyTrend($base()->pluck('assessments.created_at'), $reports()->pluck('community_reports.created_at'), $from, $to),
            'top_fraud_modes' => $reports()
                ->join('fraud_modes', 'fraud_modes.id', '=', 'community_reports.fraud_mode_id')
                ->selectRaw('fraud_modes.name as fraud_mode, count(*) as n')
                ->groupBy('fraud_modes.name')
                ->orderByDesc('n')->orderBy('fraud_modes.name')->limit(5)->get()
                ->map(fn ($r) => ['fraud_mode' => $r->fraud_mode, 'count' => (int) $r->n])
                ->all(),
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
            'contains_seed_data' => ! $realOnly && ($base()->where('assessments.is_seed', true)->exists() || $reports()->where('community_reports.is_seed', true)->exists()),
        ];
    }

    // GET /admin/stats (API.md §12.1). Participants only (role = user), like the F3 CSV export.
    public function adminStats(Carbon $from, Carbon $to): array
    {
        $participants = User::where('role', 'user')->select('id');
        // Cohort = participants with any test submitted in the range; all their attempts and SUS count, whenever
        // submitted, so pre and post averages always describe the same people.
        $cohort = TestAttempt::submitted()->whereIn('user_id', $participants)->whereBetween('submitted_at', [$from, $to])->select('user_id');
        $attempts = TestAttempt::submitted()->whereIn('user_id', $cohort)->get(['id', 'user_id', 'type', 'score', 'n_gain']);
        [$pre, $post] = [$attempts->where('type', 'pre'), $attempts->where('type', 'post')];
        $gains = $post->pluck('n_gain')->filter(fn ($g) => $g !== null);
        $sus = SusResponse::whereIn('user_id', $cohort)->pluck('sus_score');
        $avg = fn ($values, int $dp = 2) => $values->count() ? round((float) $values->avg(), $dp) : null;

        return [
            'evaluation' => [
                'participants' => [
                    'registered' => User::where('role', 'user')->where('created_at', '<=', $to)->count(),
                    'pretest_done' => $pre->count(),
                    'posttest_done' => $post->count(),
                    'sus_done' => $sus->count(),
                ],
                'avg_pretest' => $avg($pre->pluck('score')),
                'avg_posttest' => $avg($post->pluck('score')),
                'avg_n_gain' => $avg($gains, 4), // mean of per-participant gains, not the gain of the means
                'n_gain_distribution' => collect(['tinggi', 'sedang', 'rendah'])->map(fn ($c) => [
                    'category' => $c,
                    'count' => $gains->filter(fn ($g) => $this->scoring->nGainCategory((float) $g) === $c)->count(),
                ])->all(),
                'by_competency' => $this->competencyAverages($attempts),
                'avg_sus' => $avg($sus),
            ],
            'simulation' => $this->simulationStats($participants, $from, $to),
            'moderation' => ['pending_reports' => CommunityReport::where('status', 'pending')->count()], // the whole queue, not the range
        ];
    }

    // Finished sessions of participants (no guests, no admins) in the range.
    private function simulationStats($participants, Carbon $from, Carbon $to): array
    {
        $sessions = ReviewAttempt::whereIn('user_id', $participants)->whereNotNull('finished_at')
            ->whereBetween('finished_at', [$from, $to])->get(['id', 'correct_count', 'total_items']);
        $missed = ReviewAttemptItem::whereIn('review_attempt_id', $sessions->pluck('id'))->where('is_correct', false)
            ->with('reviewCase:id,red_flags')->get()
            ->flatMap(fn ($i) => $i->reviewCase->red_flags ?? [])->countBy()->sortDesc()->take(5);

        return [
            'sessions_finished' => $sessions->count(),
            'avg_accuracy' => $sessions->count() ? round($sessions->avg(fn ($s) => $s->correct_count / $s->total_items * 100), 1) : null,
            'most_missed_red_flags' => $missed->map(fn ($n, $tag) => ['tag' => $tag, 'label' => RedFlags::label($tag), 'missed' => $n])->values()->all(),
        ];
    }

    // Average of each attempt's per-competency score (0–100), split by pre/post.
    private function competencyAverages($attempts): array
    {
        $type = $attempts->pluck('type', 'id');
        $perAttempt = DB::table('test_answers')
            ->join('questions', 'questions.id', '=', 'test_answers.question_id') // includes soft-deleted questions
            ->whereIn('test_answers.test_attempt_id', $attempts->pluck('id'))
            ->selectRaw('test_answers.test_attempt_id as attempt, questions.competency as competency, sum(case when test_answers.is_correct then 1 else 0 end) as correct, count(*) as total')
            ->groupBy('test_answers.test_attempt_id', 'questions.competency')
            ->get();

        return collect(Question::COMPETENCIES)->map(function ($c) use ($perAttempt, $type) {
            $scores = fn (string $t) => $perAttempt->where('competency', $c)->filter(fn ($r) => $type[$r->attempt] === $t)
                ->map(fn ($r) => $r->correct / $r->total * 100);

            return [
                'competency' => $c,
                'avg_pre' => $scores('pre')->count() ? round($scores('pre')->avg(), 2) : null,
                'avg_post' => $scores('post')->count() ? round($scores('post')->avg(), 2) : null,
            ];
        })->all();
    }

    // Months are bucketed in PHP from the stored local timestamps, so SQLite and MySQL agree.
    // shortcut: loads created_at for every row in range; fine for thousands, aggregate in SQL past ~100k rows.
    private function monthlyTrend(Collection $assessmentTimes, Collection $reportTimes, Carbon $from, Carbon $to): array
    {
        $byMonth = fn (Collection $times) => $times->countBy(fn ($at) => Carbon::parse($at)->format('Y-m'));
        [$assessments, $reports] = [$byMonth($assessmentTimes), $byMonth($reportTimes)];
        $months = [];
        for ($m = $from->copy()->startOfMonth(); $m->lte($to); $m->addMonth()) {
            $key = $m->format('Y-m');
            $months[] = ['month' => $key, 'assessments' => (int) ($assessments[$key] ?? 0), 'reports' => (int) ($reports[$key] ?? 0)];
        }

        return $months;
    }
}
