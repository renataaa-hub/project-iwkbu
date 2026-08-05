<?php

namespace App\Models;

use App\Enums\BillingStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model Billing — Header tagihan per perusahaan per bulan.
 *
 * Relasi:
 * - belongsTo Company
 * - belongsTo User (generated_by)
 * - hasMany BillingItem
 * - hasOne Invoice
 * - hasMany Payment
 */
class Billing extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'billing_number',
        'billing_year',
        'billing_month',
        'total_amount',
        'paid_amount',
        'outstanding_amount',
        'status',
        'generated_by',
        'generated_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'billing_year' => 'integer',
            'billing_month' => 'integer',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'outstanding_amount' => 'decimal:2',
            'status' => BillingStatus::class,
            'generated_at' => 'datetime',
        ];
    }

    // =========================================================
    // RELATIONSHIPS
    // =========================================================

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BillingItem::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    // =========================================================
    // SCOPES
    // =========================================================

    public function scopeByPeriod($query, int $year, ?int $month = null)
    {
        $query->where('billing_year', $year);

        if ($month !== null) {
            $query->where('billing_month', $month);
        }

        return $query;
    }

    public function scopeByStatus($query, BillingStatus $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByCompany($query, int $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeUnpaid($query)
    {
        return $query->whereIn('status', [BillingStatus::UNPAID, BillingStatus::PARTIAL]);
    }

    // =========================================================
    // ACCESSORS
    // =========================================================

    public function getFormattedTotalAttribute(): string
    {
        return 'Rp ' . number_format($this->total_amount, 0, ',', '.');
    }

    public function getFormattedOutstandingAttribute(): string
    {
        return 'Rp ' . number_format($this->outstanding_amount, 0, ',', '.');
    }

    public function getPeriodLabelAttribute(): string
    {
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return ($months[$this->billing_month] ?? '') . ' ' . $this->billing_year;
    }
}
