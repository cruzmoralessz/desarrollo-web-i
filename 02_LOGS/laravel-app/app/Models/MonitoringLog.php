<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonitoringLog extends Model
{
    protected $fillable = [
        'request_id',
        'level',
        'event_type',
        'message',
        'method',
        'endpoint',
        'status_code',
        'duration_ms',
        'user_id',
        'context',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
            'status_code' => 'integer',
            'duration_ms' => 'integer',
        ];
    }
}