<?php

namespace App\Observers;

use App\Enums\BillingStatus;
use App\Models\Billing;

/**
 * Observer untuk Billing.
 */
class BillingObserver
{
    /**
     * Handle the Billing "creating" event.
     */
    public function creating(Billing $billing): void
    {
        // Hitung outstanding amount saat awal dibuat jika belum ada
        if (empty($billing->outstanding_amount)) {
            $billing->outstanding_amount = $billing->total_amount;
        }
        
        if (empty($billing->status)) {
            $billing->status = BillingStatus::UNPAID;
        }
    }

    /**
     * Handle the Billing "updating" event.
     */
    public function updating(Billing $billing): void
    {
        // Update outstanding amount jika total_amount atau paid_amount berubah
        if ($billing->isDirty('total_amount') || $billing->isDirty('paid_amount')) {
            $billing->outstanding_amount = max(0, $billing->total_amount - $billing->paid_amount);
            
            // Auto update status
            if ($billing->outstanding_amount <= 0) {
                $billing->status = BillingStatus::PAID;
            } elseif ($billing->paid_amount > 0) {
                $billing->status = BillingStatus::PARTIAL;
            } else {
                $billing->status = BillingStatus::UNPAID;
            }
        }
    }
}
