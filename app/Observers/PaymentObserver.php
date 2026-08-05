<?php

namespace App\Observers;

use App\Models\Payment;
use Illuminate\Support\Str;

/**
 * Observer untuk Payment.
 */
class PaymentObserver
{
    /**
     * Handle the Payment "creating" event.
     */
    public function creating(Payment $payment): void
    {
        if (empty($payment->payment_number)) {
            // Generate temporary payment number if not set (should be handled by service, but fallback here)
            $prefix = config('iwkbu.billing.payment_prefix', 'PAY');
            $date = now()->format('Y/m/d');
            $random = strtoupper(Str::random(6));
            $payment->payment_number = "{$prefix}/{$date}/{$random}";
        }
    }
}
