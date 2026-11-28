<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Assessment;
use App\Models\EduModule;
use App\Models\ModuleProgress;
use App\Models\SusResponse;
use App\Models\TestAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Evaluation flow rules (PRD F3, Alur B; API.md §3.5).
class EvaluationProgressService
{
    public const MODULES_REQUIRED = 3;

    public function for(User $user): array
    {
        $attempts = TestAttempt::where('user_id', $user->id)->submitted()->get()->keyBy('type');
        $pre = $attempts->get('pre');
        $s = $this->state($user, $pre);
        $posttestDone = $attempts->has('post');
        $susDone = SusResponse::where('user_id', $user->id)->exists();

        return [
            'pretest_done' => (bool) $pre,
            'modules_completed' => $s['modules'],
            'modules_required' => self::MODULES_REQUIRED,
            'simulation_done' => $s['simulation'],
            'assessments_count' => $s['assessments'],
            'posttest_unlocked' => $s['unlocked'],
            'posttest_done' => $posttestDone,
            'sus_done' => $susDone,
            'next_step' => $this->nextStep((bool) $pre, $s, $posttestDone, $susDone),
        ];
    }

    public function assertPosttestUnlocked(User $user): void
    {
        $pre = TestAttempt::where('user_id', $user->id)->where('type', 'pre')->submitted()->first();
        if (! $pre) {
            throw new ApiException('Selesaikan pre-test terlebih dahulu.', 'PRETEST_REQUIRED', 403);
        }
        $s = $this->state($user, $pre);
        if ($s['unlocked']) {
            return;
        }

        $requirements = [
            'modules_completed' => ['current' => $s['modules'], 'required' => self::MODULES_REQUIRED, 'met' => $s['modules'] >= self::MODULES_REQUIRED],
            'assessments_count' => ['current' => $s['assessments'], 'required' => 1, 'met' => $s['assessments'] >= 1],
        ];
        if ($s['simulation'] !== null) {
            $requirements['simulation_done'] = ['met' => $s['simulation']];
        }

        throw new ApiException('Post-test belum terbuka.', 'POSTTEST_LOCKED', 403, ['requirements' => $requirements]);
    }

    public function pretestDone(User $user): bool
    {
        return TestAttempt::where('user_id', $user->id)->where('type', 'pre')->submitted()->exists();
    }

    private function state(User $user, ?TestAttempt $pre): array
    {
        $modules = ModuleProgress::where('user_id', $user->id)
            ->whereIn('edu_module_id', EduModule::where('is_published', true)->select('id'))
            ->count();
        // Only assessments made after the pre-test count: the post-test measures what happened in between.
        $assessments = $pre ? Assessment::where('user_id', $user->id)->where('created_at', '>=', $pre->submitted_at)->count() : 0;
        $simulation = $this->simulationDone($user, $pre);
        $unlocked = $pre !== null
            && $modules >= self::MODULES_REQUIRED
            && $assessments >= 1
            && $simulation !== false;

        return compact('modules', 'assessments', 'simulation', 'unlocked');
    }

    // shortcut: the simulation requirement switches on by itself once F5 creates review_attempts; until then null (not required).
    private function simulationDone(User $user, ?TestAttempt $pre): ?bool
    {
        if (! Schema::hasTable('review_attempts')) {
            return null;
        }

        return DB::table('review_attempts')
            ->where('user_id', $user->id)
            ->whereNotNull('finished_at')
            ->when($pre, fn ($q) => $q->where('finished_at', '>=', $pre->submitted_at))
            ->exists();
    }

    private function nextStep(bool $pre, array $s, bool $postDone, bool $susDone): string
    {
        return match (true) {
            ! $pre => 'Kerjakan pre-test dulu.',
            ! $postDone && $s['modules'] < self::MODULES_REQUIRED => sprintf('Selesaikan %d modul edukasi lagi untuk membuka post-test.', self::MODULES_REQUIRED - $s['modules']),
            ! $postDone && $s['simulation'] === false => 'Selesaikan 1 sesi simulasi ulasan untuk membuka post-test.',
            ! $postDone && $s['assessments'] < 1 => 'Lakukan 1 penilaian toko untuk membuka post-test.',
            ! $postDone => 'Kerjakan post-test.',
            ! $susDone => 'Isi kuesioner kepuasan (SUS).',
            default => 'Semua langkah evaluasi selesai. Terima kasih!',
        };
    }
}
