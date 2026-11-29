<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

// F5 made one finished simulation session a post-test requirement; tests about other requirements use this.
function finishSimulation(App\Models\User $user, $at = null): void
{
    App\Models\ReviewAttempt::create(['user_id' => $user->id, 'total_items' => 10, 'correct_count' => 7, 'started_at' => $at ?? now(), 'finished_at' => $at ?? now()]);
}
