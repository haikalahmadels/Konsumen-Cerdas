<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\TestAttempt;
use App\Models\User;

// Evaluation flow rules (PRD F3, Alur B). Full progress payload and unlock rules arrive in Task 4.
class EvaluationProgressService
{
    public function assertPosttestUnlocked(User $user): void
    {
        if (! TestAttempt::where('user_id', $user->id)->where('type', 'pre')->submitted()->exists()) {
            throw new ApiException('Selesaikan pre-test terlebih dahulu.', 'PRETEST_REQUIRED', 403);
        }
    }
}
