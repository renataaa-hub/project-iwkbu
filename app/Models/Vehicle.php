<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model Vehicle — Kendaraan angkutan umum.
 *
 * Entitas utama yang menjadi basis generate tagihan IWKBU.
 *
 * Relasi:
 * - belongsTo Company (perusahaan pemilik)
 * - belongsTo VehicleType (jenis kendaraan)
 * - belongsTo Tariff (tarif yang berlaku)
 * - belongsTo Branch (Nama Cabang / Wilayah)
 * - belongsTo Counter (kode loket pendaftaran)
 * - hasMany BillingItem (item tagihan)
 */
class Vehicle extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'branch_id',
        'vehicle_type_id',
        'tariff_id',
        'counter_id',
        'plate_number',
        'route',
        'registration_date',
        'expiry_date',
        'arrears_months',
        'payment_status',
        'is_active',
        'vehicle_status',
    ];

    protected function casts(): array
    {
        return [
            'registration_date' => 'date',
            'expiry_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    // =========================================================
    // RELATIONSHIPS
    // =========================================================

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }

    public function tariff(): BelongsTo
    {
        return $this->belongsTo(Tariff::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function counter(): BelongsTo
    {
        return $this->belongsTo(Counter::class);
    }

    public function billingItems(): HasMany
    {
        return $this->hasMany(BillingItem::class);
    }

    public function vehiclePayments(): HasMany
    {
        return $this->hasMany(VehiclePayment::class);
    }

    // =========================================================
    // SCOPES
    // =========================================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByCompany($query, int $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeByCounter($query, int $counterId)
    {
        return $query->where('counter_id', $counterId);
    }

    public function scopeByBranch($query, int $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeSearch($query, ?string $search)
    {
        if (empty($search)) {
            return $query;
        }

        return $query->where(function ($q) use ($search) {
            $q->where('plate_number', 'ilike', "%{$search}%")
              ->orWhere('route', 'ilike', "%{$search}%");
        });
    }
}
