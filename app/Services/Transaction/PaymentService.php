<?php

namespace App\Services\Transaction;

use App\Enums\PaymentStatus;
use App\Models\Billing;
use App\Models\Payment;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    public function __construct(
        protected PaymentRepositoryInterface $paymentRepository
    ) {}

    public function getDatatableData()
    {
        $query = $this->paymentRepository->getDatatableQuery();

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
            ->editColumn('status', function (Payment $payment) {
                return match($payment->status) {
                    PaymentStatus::PENDING => '<span class="badge bg-warning text-dark">Pending</span>',
                    PaymentStatus::VERIFIED => '<span class="badge bg-success">Terverifikasi</span>',
                    PaymentStatus::REJECTED => '<span class="badge bg-danger">Ditolak</span>',
                };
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
                $proofPath = $data['proof_file']->store('payments', 'public');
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
}
