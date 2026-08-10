<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentUploadRow extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'tarif' => 'decimal:2',
        'jmlh_rp_menunggak' => 'decimal:2',
        'tanggal_transaksi_terakhir' => 'date',
        'mulai_berlaku' => 'date',
        'akhir_berlaku' => 'date',
    ];

    public function documentUpload(): BelongsTo
    {
        return $this->belongsTo(DocumentUpload::class);
    }
}
