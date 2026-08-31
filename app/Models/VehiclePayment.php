<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * Model VehiclePayment — Rekap pembayaran per kendaraan (manual).
 *
 * Digunakan oleh fitur Rekap Pembayaran untuk mencatat pembayaran
 * yang diterima secara manual tanpa integrasi payment gateway.
 *
 * Relasi:
 * - belongsTo Vehicle
 * - belongsTo Billing (opsional, jika ada tagihan terkait)
 * - belongsTo User (created_by)
 */
class VehiclePayment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'vehicle_id',
        'billing_id',
        'payment_date',
        'proof_file',
        'amount',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'amount'       => 'decimal:2',
        ];
    }

    // =========================================================
    // RELATIONSHIPS
    // =========================================================

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function billing(): BelongsTo
    {
        return $this->belongsTo(Billing::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // =========================================================
    // ACCESSORS
    // =========================================================

    /**
     * Format nominal dalam Rupiah.
     */
    public function getFormattedAmountAttribute(): string
    {
        if (!$this->amount) {
            return '-';
        }
        return 'Rp ' . number_format($this->amount, 0, ',', '.');
    }

    /**
     * URL publik file bukti pembayaran.
     */
    public function getProofUrlAttribute(): string
    {
        return Storage::url($this->proof_file);
    }
}
