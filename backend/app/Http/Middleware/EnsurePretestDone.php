<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Services\EvaluationProgressService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// PRD F3: modules and simulation stay locked for signed-in participants until the pre-test is submitted.
// Guests and admins are never locked; works on public routes by reading the optional sanctum user.
class EnsurePretestDone
{
    public function __construct(private EvaluationProgressService $progress) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('sanctum');
        if ($user && ! $user->isAdmin() && ! $this->progress->pretestDone($user)) {
            throw new ApiException('Selesaikan pre-test terlebih dahulu.', 'PRETEST_REQUIRED', 403);
        }

        return $next($request);
    }
}
