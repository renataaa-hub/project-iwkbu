<?php

namespace App\Services\Transaction;

use App\Enums\BillingStatus;
use App\Enums\PaymentStatus;
use App\Models\Billing;
use App\Models\Payment;
use App\Models\PaymentVerification;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    public function __construct(
        protected PaymentRepositoryInterface $paymentRepository
    ) {}

    public function getDatatableData(?PaymentStatus $status = null)
    {
        $query = $this->paymentRepository->getDatatableQuery()
            ->when($status, fn ($q) => $q->where('payments.status', $status));

        return datatables()->eloquent($query)
            ->addIndexColumn()
            ->addColumn('billing_number', function (Payment $payment) {
                return $payment->billing->billing_number ?? '-';
            })
            ->addColumn('company_name', function (Payment $payment) {
                return $payment->billing->company->name ?? '-';
            })
            ->editColumn('amount', function (Payment $payment) {
                return $payment->formatted_amount;
            })
            ->editColumn('payment_date', function (Payment $payment) {
                return $payment->payment_date?->format('d/m/Y');
            })
            ->editColumn('status', function (Payment $payment) {
                $textClass = $payment->status === PaymentStatus::PENDING ? ' text-dark' : '';
                return '<span class="badge bg-' . $payment->status->badge() . $textClass . '">' . $payment->status->label() . '</span>';
            })
            ->addColumn('action', function (Payment $payment) {
                return view('transaction.payments._action', compact('payment'))->render();
            })
            ->rawColumns(['action', 'status'])
            ->make(true);
    }

    public function processPayment(array $data): Payment
    {
        DB::beginTransaction();
        try {
            $billingId = $data['billing_id'];
            $amount = $data['amount'];
            
            // Get billing record
            $billing = Billing::lockForUpdate()->findOrFail($billingId);
            
            if ($billing->outstanding_amount <= 0) {
                throw new \Exception("Tagihan ini sudah lunas.");
            }
            
            if ($amount > $billing->outstanding_amount) {
                throw new \Exception("Nominal pembayaran tidak boleh melebihi sisa tagihan (Rp " . number_format($billing->outstanding_amount, 0, ',', '.') . ").");
            }

            // Handle file upload if any
            $proofPath = null;
            if (isset($data['proof_file']) && $data['proof_file'] instanceof \Illuminate\Http\UploadedFile) {
                $proofPath = $data['proof_file']->store('payments', 'local');
            }

            // By default, payment is pending until verified by finance/admin
            $payment = $this->paymentRepository->create([
                'billing_id' => $billingId,
                'payment_number' => $this->paymentRepository->generatePaymentNumber(),
                'payment_date' => $data['payment_date'],
                'amount' => $amount,
                'payment_method' => $data['payment_method'],
                'bank_name' => $data['bank_name'] ?? null,
                'account_number' => $data['account_number'] ?? null,
                'account_name' => $data['account_name'] ?? null,
                'reference_number' => $data['reference_number'] ?? null,
                'proof_file' => $proofPath,
                'status' => PaymentStatus::PENDING,
                'created_by' => auth()->id(),
                'notes' => $data['notes'] ?? null,
            ]);
            
            DB::commit();
            return $payment;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error processing payment: ' . $e->getMessage());
            throw $e;
        }
    }

    public function cancelPayment(int $id): bool
    {
        DB::beginTransaction();
        try {
            $payment = $this->paymentRepository->find($id);
            
            if ($payment->status === PaymentStatus::VERIFIED) {
                throw new \Exception("Pembayaran yang sudah diverifikasi tidak dapat dibatalkan melalui fitur ini (butuh otorisasi khusus).");
            }

            $result = $this->paymentRepository->delete($id);
            DB::commit();
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error cancelling payment: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Verifikasi pembayaran oleh finance. Disetujui: nominal masuk ke tagihan (terbayar/sisa/status).
     * Ditolak: tagihan tidak berubah, alasan dicatat agar petugas bisa mencatat ulang.
     */
    public function verifyPayment(Payment $payment, bool $approve, ?string $reason = null): Payment
    {
        return DB::transaction(function () use ($payment, $approve, $reason) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);

            if ($payment->status !== PaymentStatus::PENDING) {
                throw new \Exception('Pembayaran ini sudah ' . strtolower($payment->status->label()) . '.');
            }

            if ($approve) {
                $billing = Billing::lockForUpdate()->findOrFail($payment->billing_id);

                if ($payment->amount > $billing->outstanding_amount) {
                    throw new \Exception('Nominal pembayaran melebihi sisa tagihan (Rp ' . number_format($billing->outstanding_amount, 0, ',', '.') . ').');
                }

                $billing->paid_amount += $payment->amount;
                $billing->outstanding_amount -= $payment->amount;
                $billing->status = $billing->outstanding_amount <= 0 ? BillingStatus::PAID : BillingStatus::PARTIAL;
                $billing->save();
            }

            $status = $approve ? PaymentStatus::VERIFIED : PaymentStatus::REJECTED;
            $payment->update(['status' => $status]);

            PaymentVerification::create([
                'payment_id' => $payment->id,
                'status' => $status->value,
                'rejection_reason' => $approve ? null : $reason,
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);

            return $payment;
        });
    }
}
