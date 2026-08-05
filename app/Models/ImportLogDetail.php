<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model ImportLogDetail — Detail per baris import Excel.
 */
class ImportLogDetail extends Model
{
    protected $fillable = [
        'import_log_id',
        'row_number',
        'row_data',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'row_number' => 'integer',
            'row_data' => 'array',
        ];
    }

    // =========================================================
    // RELATIONSHIPS
    // =========================================================

    public function importLog(): BelongsTo
    {
        return $this->belongsTo(ImportLog::class);
    }
}
