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

    public const STATUS_LUNAS = 'LUNAS';
    public const STATUS_TIDAK_LUNAS = 'TIDAK LUNAS';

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
            // Format Y-m-d saat diserialisasi agar terbaca input tanggal di form edit
            'registration_date' => 'date:Y-m-d',
            'expiry_date' => 'date:Y-m-d',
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

    /**
     * Kendaraan lunas = masa berlaku IWKBU belum habis (akhir berlaku >= hari ini).
     * Sama dengan rumus di Excel sumber: =IF(akhir_berlaku>=TODAY(),"LUNAS","TIDAK LUNAS").
     */
    public function scopePaidOff($query)
    {
        return $query->whereDate('expiry_date', '>=', today());
    }

    /** Kendaraan belum lunas: masa berlaku sudah lewat, atau tanggalnya tidak diketahui. */
    public function scopeUnpaid($query)
    {
        return $query->where(fn ($q) => $q->whereNull('expiry_date')->orWhereDate('expiry_date', '<', today()));
    }

    // =========================================================
    // HELPERS
    // =========================================================

    /**
     * Status lunas dihitung dari tanggal akhir berlaku, bukan dari kolom payment_status,
     * karena status berubah sendiri seiring waktu (hari ini lunas, besok bisa jatuh tempo).
     */
    public function isPaidOff(): bool
    {
        return $this->expiry_date !== null && $this->expiry_date->startOfDay()->gte(today());
    }

    public function paymentStatusLabel(): string
    {
        return $this->isPaidOff() ? self::STATUS_LUNAS : self::STATUS_TIDAK_LUNAS;
    }

    /**
     * Normalisasi nilai "Status Lunas IWKBU" dari Excel. Kolom itu sering terbaca sebagai
     * teks rumus (=IF(M2>=TODAY(),...)), jadi statusnya diturunkan dari akhir berlaku.
     */
    /**
     * Bulan menunggak dari akhir masa berlaku, sama dengan perhitungan dashboard
     * (ArrearsInsightService): bulan penuh sejak akhir berlaku + 1 untuk bulan berjalan.
     * Belum lewat / tanpa tanggal = 0.
     */
    public static function monthsOverdue(mixed $expiryDate): int
    {
        if ($expiryDate === null || $expiryDate === '') {
            return 0;
        }

        $date = $expiryDate instanceof \DateTimeInterface
            ? \Illuminate\Support\Carbon::instance($expiryDate)->startOfDay()
            : \Illuminate\Support\Carbon::parse($expiryDate)->startOfDay();

        if ($date->gte(today())) {
            return 0;
        }

        $diff = $date->diff(today());

        return $diff->y * 12 + $diff->m + 1;
    }

    public static function resolvePaymentStatus(mixed $expiryDate, ?string $raw = null): string
    {
        $raw = strtoupper(trim((string) $raw));
        if (in_array($raw, [self::STATUS_LUNAS, self::STATUS_TIDAK_LUNAS], true) && $expiryDate === null) {
            return $raw;
        }

        if ($expiryDate === null || $expiryDate === '') {
            return self::STATUS_TIDAK_LUNAS;
        }

        $date = $expiryDate instanceof \DateTimeInterface
            ? \Illuminate\Support\Carbon::instance($expiryDate)
            : \Illuminate\Support\Carbon::parse($expiryDate);

        return $date->startOfDay()->gte(today()) ? self::STATUS_LUNAS : self::STATUS_TIDAK_LUNAS;
    }
}
