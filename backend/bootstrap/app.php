<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
            'pretest.done' => \App\Http\Middleware\EnsurePretestDone::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $isApi = fn (Request $request) => $request->is('api/*');

        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $isApi($request) || $request->expectsJson());

        // Uniform error bodies for the SPA (docs/API.md §1.4–1.5). Validation keeps Laravel's 422 shape.
        $error = fn (string $message, string $code, int $status) => response()->json(['message' => $message, 'code' => $code], $status);

        $exceptions->render(function (Throwable $e, Request $request) use ($isApi, $error) {
            if (! $isApi($request) || $e instanceof ValidationException) {
                return null;
            }

            return match (true) {
                $e instanceof AuthenticationException => $error('Sesi berakhir. Silakan masuk lagi.', 'UNAUTHENTICATED', 401),
                $e instanceof AuthorizationException, $e instanceof AccessDeniedHttpException => $error('Kamu tidak punya akses ke halaman ini.', 'FORBIDDEN', 403),
                $e instanceof ModelNotFoundException, $e instanceof NotFoundHttpException => $error('Data tidak ditemukan.', 'NOT_FOUND', 404),
                $e instanceof ThrottleRequestsException => $error('Terlalu banyak percobaan. Coba lagi sebentar lagi.', 'TOO_MANY_REQUESTS', 429)
                    ->withHeaders($e->getHeaders()),
                $e instanceof HttpExceptionInterface => null,
                ! config('app.debug') => $error('Terjadi kesalahan di server.', 'SERVER_ERROR', 500),
                default => null,
            };
        });
    })->create();
