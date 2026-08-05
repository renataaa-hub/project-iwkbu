<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model Payment — Data pembayaran.
 *
 * Relasi:
 * - belongsTo Billing
 * - belongsTo User (created_by)
 * - hasMany PaymentItem
 * - hasMany PaymentVerification
 */
class Payment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'billing_id',
        'payment_number',
        'payment_date',
        'amount',
        'payment_method',
        'bank_name',
        'account_number',
        'account_name',
        'reference_number',
        'proof_file',
        'status',
        'created_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'amount' => 'decimal:2',
            'payment_method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
        ];
    }

    // =========================================================
    // RELATIONSHIPS
    // =========================================================

    public function billing(): BelongsTo
    {
        return $this->belongsTo(Billing::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PaymentItem::class);
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(PaymentVerification::class);
    }

    // =========================================================
    // SCOPES
    // =========================================================

    public function scopeByStatus($query, PaymentStatus $status)
    {
        return $query->where('status', $status);
    }

    public function scopePending($query)
    {
        return $query->where('status', PaymentStatus::PENDING);
    }

    // =========================================================
    // ACCESSORS
    // =========================================================

    public function getFormattedAmountAttribute(): string
    {
        return 'Rp ' . number_format($this->amount, 0, ',', '.');
    }

    /**
     * Verifikasi terakhir.
     */
    public function getLatestVerificationAttribute(): ?PaymentVerification
    {
        return $this->verifications()->latest()->first();
    }
}
