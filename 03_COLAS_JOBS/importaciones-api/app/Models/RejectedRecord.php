<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class RejectedRecord extends Model
{
    protected $fillable = [
        'import_id',
        'import_batch_id',
        'row_number',
        'original_data',
        'errors',
    ];

    protected function casts(): array
    {
        return [
            'original_data' => 'array',
            'errors' => 'array',
        ];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(Import::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'import_batch_id');
    }
}
