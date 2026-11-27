<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

// Usage: ->middleware('role:admin') or 'role:user,admin'. Rendered as 403 FORBIDDEN (bootstrap/app.php).
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! in_array($request->user()?->role, $roles, true)) {
            throw new AccessDeniedHttpException;
        }

        return $next($request);
    }
}
