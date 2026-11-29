<?php

namespace App\Services;

use App\Models\MonitoringLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

class MonitoringLogService
{
    private const LEVELS = [
        'DEBUG' => 'debug',
        'INFO' => 'info',
        'WARNING' => 'warning',
        'ERROR' => 'error',
        'CRITICAL' => 'critical',
    ];

    public function record(
        string $level,
        string $eventType,
        string $message,
        array $data = []
    ): void {

        $level = strtoupper($level);

        if (!isset(self::LEVELS[$level])) {
            $level = 'INFO';
        }

        $logLevel = self::LEVELS[$level];

        $context = $this->sanitize(
            $data['context'] ?? []
        );

        $record = [
            'request_id' => $data['request_id'] ?? null,
            'level' => $level,
            'event_type' => $eventType,
            'message' => $message,
            'method' => $data['method'] ?? null,
            'endpoint' => $data['endpoint'] ?? null,
            'status_code' => $data['status_code'] ?? null,
            'duration_ms' => $data['duration_ms'] ?? null,
            'user_id' => $data['user_id'] ?? null,
            'context' => $context ?: null,
        ];

        // Guardar en archivo JSON.
        try {
            Log::channel('monitoring_json')->log(
                $logLevel,
                $message,
                $record
            );
        } catch (Throwable $exception) {
            error_log('No se pudo guardar el registro JSON.');
        }

        // Guardar en MySQL.
        try {
            $storedLog = MonitoringLog::create($record);
            $this->createAlertsIfNeeded($storedLog);
        } catch (Throwable $exception) {
            error_log('No se pudo guardar el registro en la base de datos.');
        }
    }

    private function createAlertsIfNeeded(MonitoringLog $log): void
    {
        // Los eventos de alerta nunca generan nuevas alertas.
        if (str_starts_with($log->event_type, 'alert.')) {
            return;
        }

        if ($log->level === 'CRITICAL') {
            $this->record('WARNING', 'alert.critical', 'Critical event alert generated.', [
                'request_id' => $log->request_id,
                'method' => $log->method,
                'endpoint' => $log->endpoint,
                'status_code' => $log->status_code,
                'user_id' => $log->user_id,
                'context' => [
                    'source_log_id' => $log->id,
                    'source_event_type' => $log->event_type,
                ],
            ]);
        }

        if (! in_array($log->level, ['ERROR', 'CRITICAL'], true)) {
            return;
        }

        $threshold = max(1, (int) config('monitoring.alerts.repeated_error_threshold', 3));
        $windowMinutes = max(1, (int) config('monitoring.alerts.window_minutes', 15));
        $since = Carbon::now()->subMinutes($windowMinutes);

        $repeatedCount = MonitoringLog::query()
            ->whereIn('level', ['ERROR', 'CRITICAL'])
            ->where('event_type', $log->event_type)
            ->where('endpoint', $log->endpoint)
            ->where('created_at', '>=', $since)
            ->count();

        // Solo se alerta al alcanzar exactamente el umbral, no por cada error posterior.
        if ($repeatedCount === $threshold) {
            $this->record('WARNING', 'alert.recurrent', 'Repeated error alert generated.', [
                'request_id' => $log->request_id,
                'method' => $log->method,
                'endpoint' => $log->endpoint,
                'status_code' => $log->status_code,
                'user_id' => $log->user_id,
                'context' => [
                    'source_event_type' => $log->event_type,
                    'window_minutes' => $windowMinutes,
                    'threshold' => $threshold,
                    'error_count' => $repeatedCount,
                ],
            ]);
        }
    }

    private function sanitize(array $context): array
    {
        foreach ($context as $key => $value) {

            if (preg_match(
                '/password|token|authorization|cookie|secret|api[_-]?key|private[_-]?key/i',
                (string) $key
            )) {
                $context[$key] = '[REDACTED]';

            } elseif (is_array($value)) {
                $context[$key] = $this->sanitize($value);
            }
        }

        return $context;
    }
}
