<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model BillingItem — Detail tagihan per kendaraan.
 *
 * plate_number, route, tariff_amount adalah snapshot data
 * pada saat tagihan di-generate. Tidak berubah meskipun
 * data kendaraan diupdate kemudian.
 *
 * Relasi:
 * - belongsTo Billing
 * - belongsTo Vehicle
 */
class BillingItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'billing_id',
        'vehicle_id',
        'plate_number',
        'route',
        'tariff_amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tariff_amount' => 'decimal:2',
        ];
    }

    // =========================================================
    // RELATIONSHIPS
    // =========================================================

    public function billing(): BelongsTo
    {
        return $this->belongsTo(Billing::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    // =========================================================
    // ACCESSORS
    // =========================================================

    public function getFormattedAmountAttribute(): string
    {
        return 'Rp ' . number_format($this->tariff_amount, 0, ',', '.');
    }
}
