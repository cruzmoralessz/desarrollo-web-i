<?php

return [

    'slow_request_threshold_ms' => (int) env(
        'MONITORING_SLOW_REQUEST_THRESHOLD_MS',
        1000
    ),

    'log_retention_days' => (int) env('MONITORING_LOG_RETENTION_DAYS', 90),

    'alerts' => [
        'repeated_error_threshold' => (int) env(
            'MONITORING_REPEATED_ERROR_THRESHOLD',
            3
        ),
        'window_minutes' => (int) env('MONITORING_ALERT_WINDOW_MINUTES', 15),
    ],

];
