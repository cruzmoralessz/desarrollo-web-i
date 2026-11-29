<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        $middleware->prepend(
            \App\Http\Middleware\LogHttpRequests::class
        );

        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
        ]);

    })
    ->withSchedule(function (Schedule $schedule) {
        $schedule->command('monitoring:purge --force')
            ->daily()
            ->withoutOverlapping();
    })
    ->withExceptions(function (Exceptions $exceptions) {

        // Laravel reporta las excepciones antes de convertirlas en una respuesta
        // HTTP. Este es el punto fiable para registrar la excepción una sola vez.
        $exceptions->dontReportDuplicates();

        $exceptions->report(function (\Throwable $exception) {
            $request = app()->bound('request') ? app('request') : null;

            if (! $request || ! $request->is('api/*')) {
                return;
            }

            app(\App\Services\MonitoringLogService::class)->record(
                'ERROR',
                'http.exception',
                'An unexpected exception occurred.',
                [
                    'request_id' => $request->attributes->get('request_id'),
                    'method' => $request->method(),
                    'endpoint' => $request->getPathInfo(),
                    'status_code' => 500,
                    'user_id' => $request->user()?->getAuthIdentifier(),
                    'context' => [
                        'exception_class' => $exception::class,
                        'exception_code' => $exception->getCode(),
                    ],
                ]
            );
        });

        $exceptions->respond(function (Response $response) {

    $requestId = request()->attributes->get('request_id');

    $statusCode = $response->getStatusCode();

    // Ocultar detalles de errores internos de la API.
    if ($statusCode >= 500 && request()->is('api/*')) {

        $response = response()->json([
            'message' => 'Ocurrió un error interno del servidor.',
            'request_id' => $requestId,
        ], $statusCode);
    }

    // Mantener el identificador de solicitud.
    if ($requestId) {
        $response->headers->set('X-Request-ID', $requestId);
    }

    return $response;
    });

    })
    ->create();
