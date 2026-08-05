<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model PaymentItem — Detail pembayaran per billing item.
 *
 * Relasi:
 * - belongsTo Payment
 * - belongsTo BillingItem
 */
class PaymentItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'payment_id',
        'billing_item_id',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    // =========================================================
    // RELATIONSHIPS
    // =========================================================

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function billingItem(): BelongsTo
    {
        return $this->belongsTo(BillingItem::class);
    }
}
