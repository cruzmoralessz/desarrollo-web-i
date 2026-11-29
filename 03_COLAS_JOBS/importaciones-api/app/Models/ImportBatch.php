<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class ImportBatch extends Model
{
    public const STATUS_PENDING = 'pendiente';
    public const STATUS_PROCESSING = 'procesando';
    public const STATUS_COMPLETED = 'completada';
    public const STATUS_FAILED = 'fallida';

    protected $fillable = [
        'import_id',
        'batch_number',
        'start_row',
        'end_row',
        'total_records',
        'processed_records',
        'successful_records',
        'rejected_records',
        'status',
        'attempts',
        'error_message',
    ];

    public function import(): BelongsTo
    {
        return $this->belongsTo(Import::class);
    }

    public function rejectedRecords(): HasMany
    {
        return $this->hasMany(RejectedRecord::class);
    }
}
