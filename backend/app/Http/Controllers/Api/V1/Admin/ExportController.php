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

        $filename = 'evaluasi-konsumencerdas-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel opens UTF-8 correctly
            fputcsv($out, self::HEADER, ',', '"', '');
            foreach ($rows as $row) {
                fputcsv($out, $row, ',', '"', '');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
