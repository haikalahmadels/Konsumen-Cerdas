<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\SusResponse;
use App\Models\TestAnswer;
use App\Models\TestAttempt;
use App\Models\User;
use App\Services\TestScoringService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

// GET /admin/exports/evaluation (API.md §12.2): user_id only, never name or email.
class ExportController extends Controller
{
    private const HEADER = [
        'user_id', 'pre_score', 'post_score', 'n_gain', 'n_gain_category', 'sus_score',
        'pre_toko_berisiko', 'post_toko_berisiko', 'pre_ulasan_palsu', 'post_ulasan_palsu',
        'pre_hak_konsumen', 'post_hak_konsumen', 'pre_langkah_komplain', 'post_langkah_komplain',
    ];

    public function evaluation(Request $request, TestScoringService $scoring): StreamedResponse
    {
        $completedOnly = filter_var($request->query('completed_only', 'true'), FILTER_VALIDATE_BOOLEAN);
        // participants only: admin dry runs must never reach the research data
        $attempts = TestAttempt::submitted()
            ->whereIn('user_id', User::where('role', 'user')->select('id'))
            ->get()->groupBy('user_id');
        $sus = SusResponse::pluck('sus_score', 'user_id');
        $competency = Question::withTrashed()->pluck('competency', 'id');
        $answers = TestAnswer::whereIn('test_attempt_id', $attempts->flatten()->pluck('id'))->get()->groupBy('test_attempt_id');

        $byCompetency = fn (?TestAttempt $a) => $a
            ? $scoring->competencyScores($answers->get($a->id, collect())->map(fn ($x) => ['competency' => $competency[$x->question_id], 'is_correct' => $x->is_correct])->all())
            : null;
        $num = fn ($v, int $dp = 2) => $v === null ? '' : number_format((float) $v, $dp, '.', '');

        $rows = [];
        foreach ($attempts->sortKeys() as $userId => $list) {
            $pre = $list->firstWhere('type', 'pre');
            $post = $list->firstWhere('type', 'post');
            if (! $pre || ($completedOnly && ! $post)) {
                continue;
            }
            [$preC, $postC] = [$byCompetency($pre), $byCompetency($post)];
            $row = [$userId, $num($pre->score), $num($post?->score), $num($post?->n_gain, 4), $scoring->nGainCategory($post?->n_gain) ?? '', $num($sus[$userId] ?? null)];
            foreach (Question::COMPETENCIES as $c) {
                $row[] = $num($preC[$c]['score'] ?? null);
                $row[] = $num($postC[$c]['score'] ?? null);
            }
            $rows[] = $row;
        }

        return $this->csv('evaluasi-konsumencerdas-'.now()->format('Y-m-d').'.csv', self::HEADER, $rows);
    }

    // GET /admin/exports/items: 0/1 matrix (participant × question) for item validity and KR-20 in
    // research/instrumen.py. `from`/`to` (submission date) separate the instrument trial from the study.
    public function items(Request $request): StreamedResponse
    {
        $q = $request->validate([
            'type' => ['required', 'in:pre,post'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $attempts = TestAttempt::submitted()->where('type', $q['type'])
            ->whereIn('user_id', User::where('role', 'user')->select('id'))
            ->when($q['from'] ?? null, fn ($w, $d) => $w->where('submitted_at', '>=', Carbon::parse($d)->startOfDay()))
            ->when($q['to'] ?? null, fn ($w, $d) => $w->where('submitted_at', '<=', Carbon::parse($d)->endOfDay()))
            ->orderBy('user_id')->get(['id', 'user_id']);
        $answers = TestAnswer::whereIn('test_attempt_id', $attempts->pluck('id'))->get()
            ->groupBy('test_attempt_id')->map(fn ($a) => $a->pluck('is_correct', 'question_id'));

        // only questions every attempt answered, so the matrix has no gaps (the bank can change between runs)
        $questions = $answers->isEmpty() ? collect() : $answers->map(fn ($a) => $a->keys())
            ->reduce(fn ($common, $ids) => $common === null ? $ids : $common->intersect($ids))->sort()->values();

        $rows = $attempts->map(fn ($a) => [$a->user_id, ...$questions->map(fn ($id) => $answers[$a->id][$id] ? 1 : 0)])->all();

        return $this->csv("butir-{$q['type']}-".now()->format('Y-m-d').'.csv', ['peserta', ...$questions->map(fn ($id) => "Q{$id}")], $rows);
    }

    private function csv(string $filename, array $header, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel opens UTF-8 correctly
            fputcsv($out, $header, ',', '"', '');
            foreach ($rows as $row) {
                fputcsv($out, $row, ',', '"', '');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
