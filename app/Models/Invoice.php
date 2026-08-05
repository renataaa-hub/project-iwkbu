<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model Invoice — Dokumen invoice resmi.
 *
 * Relasi:
 * - belongsTo Billing
 * - belongsTo User (generated_by)
 * - hasMany InvoiceItem
 */
class Invoice extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'billing_id',
        'invoice_number',
        'invoice_date',
        'due_date',
        'total_amount',
        'notes',
        'generated_by',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'due_date' => 'date',
            'total_amount' => 'decimal:2',
        ];
    }

    // =========================================================
    // RELATIONSHIPS
    // =========================================================

    public function billing(): BelongsTo
    {
        return $this->belongsTo(Billing::class);
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    // =========================================================
    // ACCESSORS
    // =========================================================

    public function getFormattedTotalAttribute(): string
    {
        return 'Rp ' . number_format($this->total_amount, 0, ',', '.');
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->due_date->isPast() && $this->billing->status !== \App\Enums\BillingStatus::PAID;
    }
}
