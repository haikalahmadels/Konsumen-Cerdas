<?php

namespace App\Services;

use App\Exceptions\WeightsSumInvalidException;

// PRD §7 with the 2026-11-28 red-flag floor: one flag => at least sedang, both flags => tinggi.
class RiskScoringService
{
    public const MESSAGES = [
        'rendah' => 'Relatif aman. Tetap gunakan pembayaran resmi platform.',
        'sedang' => 'Waspada. Cek ulang ulasan dan identitas toko sebelum membayar.',
        'tinggi' => 'Sebaiknya jangan bertransaksi. Ada beberapa tanda bahaya.',
    ];

    public const OVERRIDE_REASONS = [
        'both' => 'Penjual meminta transfer ke rekening pribadi dan mengajak bertransaksi di luar platform.',
        'personal_account' => 'Penjual meminta transfer ke rekening pribadi, jadi risikonya minimal Sedang.',
        'off_platform' => 'Penjual mengajak bertransaksi di luar platform, jadi risikonya minimal Sedang.',
    ];

    private const RANK = ['rendah' => 0, 'sedang' => 1, 'tinggi' => 2];

    /** @param  array<int, array{weight: float, risk_value: int, red_flag_key: ?string}>  $answers */
    public function score(array $answers): array
    {
        $total = round(array_sum(array_map(fn ($a) => $a['weight'] * $a['risk_value'], $answers)), 2);
        $base = $this->levelFor($total);

        $flags = $this->distinctFlags(array_column($answers, 'red_flag_key'));
        $floor = ['rendah', 'sedang', 'tinggi'][count($flags)];
        $raised = self::RANK[$floor] > self::RANK[$base];

        return [
            'total_score' => (float) $total,
            'base_level' => $base,
            'risk_level' => $raised ? $floor : $base,
            'is_overridden' => $raised,
            'override_reason' => $raised ? $this->reasonFor($flags) : null,
        ];
    }

    /** Reason text for the red flags present; shared with AssessmentResource so reopened results match. */
    public function reasonFor(array $flagKeys): ?string
    {
        $flags = $this->distinctFlags($flagKeys);

        return match (count($flags)) {
            2 => self::OVERRIDE_REASONS['both'],
            1 => self::OVERRIDE_REASONS[$flags[0]],
            default => null,
        };
    }

    // Distinct known flags: two options tagged with the same flag still count once.
    private function distinctFlags(array $keys): array
    {
        return array_values(array_intersect(['personal_account', 'off_platform'], $keys));
    }

    public function levelFor(float $score): string
    {
        return match (true) {
            $score <= 30 => 'rendah',
            $score <= 60 => 'sedang',
            default => 'tinggi',
        };
    }

    /** @param  float[]  $weights */
    public function assertWeightsValid(array $weights): void
    {
        if (abs(array_sum($weights) - 1) > 0.0001) {
            throw new WeightsSumInvalidException;
        }
    }
}
