<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model Tariff — Tarif IWKBU berdasarkan jenis kendaraan.
 *
 * Mendukung tarif berjenjang berdasarkan waktu.
 * Tarif yang aktif saat ini: effective_date <= today AND (end_date IS NULL OR end_date >= today).
 *
 * Relasi:
 * - belongsTo VehicleType
 * - hasMany Vehicle (kendaraan yang menggunakan tarif ini)
 */
class Tariff extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'vehicle_type_id',
        'code',
        'name',
        'amount',
        'effective_date',
        'end_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            // Format Y-m-d saat diserialisasi (form edit & tabel), bukan ISO UTC yang bisa bergeser sehari
            'effective_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'is_active' => 'boolean',
        ];
    }

    // =========================================================
    // RELATIONSHIPS
    // =========================================================

    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    // =========================================================
    // SCOPES
    // =========================================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope tarif yang berlaku pada tanggal tertentu.
     */
    public function scopeEffectiveOn($query, $date = null)
    {
        $date = $date ?? now()->toDateString();

        return $query->where('effective_date', '<=', $date)
            ->where(function ($q) use ($date) {
                $q->whereNull('end_date')
                  ->orWhere('end_date', '>=', $date);
            });
    }

    // =========================================================
    // ACCESSORS
    // =========================================================

    /**
     * Format nominal tarif dalam Rupiah.
     */
    public function getFormattedAmountAttribute(): string
    {
        return 'Rp ' . number_format($this->amount, 0, ',', '.');
    }
}
