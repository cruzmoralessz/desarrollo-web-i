<?php

namespace App\Http\Middleware;

use App\Services\MonitoringLogService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class LogHttpRequests
{
    public function __construct(
        private MonitoringLogService $logs
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Crear identificador único para esta solicitud.
        $requestId = (string) Str::uuid();

        $request->attributes->set('request_id', $requestId);

        // Comenzar a medir el tiempo.
        $startedAt = hrtime(true);

        $response = $next($request);

        // Calcular duración de la solicitud.
        $duration = (int) round(
            (hrtime(true) - $startedAt) / 1_000_000
        );

        $statusCode = $response->getStatusCode();

        // Determinar severidad según el código HTTP.
        $level = match (true) {
            $statusCode >= 500 => 'ERROR',
            $statusCode >= 400 => 'WARNING',
            default => 'INFO',
        };

        $data = [
            'request_id' => $requestId,
            'method' => $request->method(),
            'endpoint' => $request->getPathInfo(),
            'status_code' => $statusCode,
            'duration_ms' => $duration,
            'user_id' => $request->user()?->getAuthIdentifier(),
        ];

        // Registrar solicitud.
        $this->logs->record(
            $level,
            'http.request',
            'HTTP request processed.',
            $data
        );

        // Comprobar si la solicitud fue lenta.
        $threshold = (int) config(
            'monitoring.slow_request_threshold_ms',
            1000
        );

        if ($threshold > 0 && $duration > $threshold) {

            $slowData = $data;

            $slowData['context'] = [
                'threshold_ms' => $threshold,
            ];

            $this->logs->record(
                'WARNING',
                'http.slow_request',
                'HTTP request exceeded the configured response-time threshold.',
                $slowData
            );
        }

        // Enviar el identificador al cliente.
        $response->headers->set('X-Request-ID', $requestId);

        return $response;
    }
}
