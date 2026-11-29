<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Import extends Model
{
    public const STATUS_PENDING = 'pendiente';
    public const STATUS_PROCESSING = 'procesando';
    public const STATUS_COMPLETED = 'completada';
    public const STATUS_FAILED = 'fallida';

    protected $fillable = [
        'uuid',
        'original_file_name',
        'file_path',
        'status',
        'total_records',
        'processed_records',
        'successful_records',
        'rejected_records',
        'rejected_file_path',
        'error_message',
        'started_at',
        'completed_at',
        'failed_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    public function progressPercentage(): float
    {
        if ($this->total_records === 0) {
            return $this->status === self::STATUS_COMPLETED ? 100.0 : 0.0;
        }

        return round(min(100, ($this->processed_records / $this->total_records) * 100), 2);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(ImportBatch::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function rejectedRecords(): HasMany
    {
        return $this->hasMany(RejectedRecord::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(ImportNotification::class);
    }
}
