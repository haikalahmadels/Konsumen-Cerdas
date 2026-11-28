<?php

namespace App\Services;

use App\Models\Question;

// PRD §10: test score, Hake N-gain (per participant) and SUS.
class TestScoringService
{
    public function score(int $correct, int $total): float
    {
        return $total > 0 ? round($correct / $total * 100, 2) : 0.0;
    }

    /** (post − pre) / (100 − pre); undefined (null) when the pre-test was already 100. */
    public function nGain(float $pre, float $post): ?float
    {
        return $pre >= 100 ? null : round(($post - $pre) / (100 - $pre), 4);
    }

    public function nGainCategory(?float $gain): ?string
    {
        return match (true) {
            $gain === null => null,
            $gain >= 0.7 => 'tinggi',
            $gain >= 0.3 => 'sedang',
            default => 'rendah',
        };
    }

    /** @param  int[]  $answers  q1..q10, each 1–5 */
    public function susScore(array $answers): float
    {
        $sum = 0;
        foreach (array_values($answers) as $i => $value) {
            $sum += $i % 2 === 0 ? $value - 1 : 5 - $value; // q1 is index 0 (odd item)
        }

        return round($sum * 2.5, 2);
    }

    /** @param  array<int, array{competency: string, is_correct: bool}>  $answers */
    public function competencyScores(array $answers): array
    {
        $out = [];
        foreach (Question::COMPETENCIES as $competency) {
            $mine = array_filter($answers, fn ($a) => $a['competency'] === $competency);
            $correct = count(array_filter($mine, fn ($a) => $a['is_correct']));
            $total = count($mine);
            $out[$competency] = ['correct' => $correct, 'total' => $total, 'score' => $total ? $this->score($correct, $total) : null];
        }

        return $out; // fixed competency order, as in API.md by_competency
    }
}
