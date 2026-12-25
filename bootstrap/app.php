<?php

use App\Http\Middleware\PanelSession;
use App\Http\Middleware\Surface;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php', web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(Surface::class);
        $middleware->web(append: [PanelSession::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, Request $r) {
            if (! in_array($r->getHost(), [config('foundation.api'), config('foundation.staff'), config('foundation.customer')], true)) {
                return null;
            }
            if ($e instanceof ValidationException) {
                return response()->json(['error' => 'validation', 'fields' => array_keys($e->errors())], 422);
            }
            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;

            return response()->json(['error' => $status >= 500 ? 'service_unavailable' : 'request_rejected'], $status, ['Cache-Control' => 'no-store']);
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
