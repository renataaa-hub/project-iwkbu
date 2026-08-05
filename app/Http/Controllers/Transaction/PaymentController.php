<?php

namespace App\Http\Controllers\Transaction;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\StorePaymentRequest;
use App\Models\Billing;
use App\Models\Payment;
use App\Services\Transaction\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService
    ) {}

    public function index(Request $request)
    {
        if ($request->ajax()) {
            return $this->paymentService->getDatatableData();
        }

        return view('transaction.payments.index');
    }

    public function store(StorePaymentRequest $request)
    {
        try {
            $payment = $this->paymentService->processPayment($request->validated());
            return redirect()->route('transaction.billings.show', $payment->billing_id)
                ->with('success', 'Pembayaran berhasil disubmit dan menunggu verifikasi.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal memproses pembayaran: ' . $e->getMessage());
        }
    }

    public function destroy(Payment $payment)
    {
        try {
            $billingId = $payment->billing_id;
            $this->paymentService->cancelPayment($payment->id);
            return redirect()->route('transaction.billings.show', $billingId)->with('success', 'Pembayaran berhasil dibatalkan/dihapus.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal membatalkan pembayaran: ' . $e->getMessage());
        }
    }
}
