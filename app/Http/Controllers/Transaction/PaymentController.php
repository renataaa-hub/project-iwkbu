<?php

namespace App\Http\Controllers\Transaction;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\StorePaymentRequest;
use App\Models\Billing;
use App\Models\CollectionVisit;
use App\Models\Payment;
use App\Services\Transaction\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService
    ) {}

    public function index(Request $request)
    {
        $status = PaymentStatus::tryFrom((string) $request->query('status'));

        if ($request->ajax()) {
            return $this->paymentService->getDatatableData($status);
        }

        $counts = Payment::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('transaction.payments.index', compact('status', 'counts'));
    }

    /**
     * Detail pembayaran untuk verifikasi finance: nominal, rekening pengirim, bukti, dan posisi tagihan.
     */
    public function show(Payment $payment)
    {
        abort_unless(auth()->user()->can('payments.view'), 403);

        $payment->load([
            'billing.company',
            'billing.collectionVisit',
            'billing.payments' => fn ($q) => $q->latest('payment_date'),
            'createdBy:id,name',
            'verifications' => fn ($q) => $q->latest('verified_at')->with('verifiedBy:id,name'),
        ]);

        $proofIsImage = $payment->proof_file
            && in_array(strtolower(pathinfo($payment->proof_file, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png'], true);

        return view('transaction.payments.show', compact('payment', 'proofIsImage'));
    }

    public function proof(Payment $payment)
    {
        abort_unless($payment->proof_file, 404);

        // Bukti baru disimpan di disk privat; bukti lama masih di disk public
        $disk = collect(['local', 'public'])->first(fn ($name) => Storage::disk($name)->exists($payment->proof_file));
        abort_unless($disk, 404);

        return Storage::disk($disk)->response($payment->proof_file);
    }

    public function verify(Request $request, Payment $payment)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'rejection_reason' => ['nullable', 'required_if:decision,reject', 'string', 'max:1000'],
        ], [
            'rejection_reason.required_if' => 'Alasan penolakan wajib diisi.',
        ]);

        try {
            $approve = $data['decision'] === 'approve';
            $this->paymentService->verifyPayment($payment, $approve, $data['rejection_reason'] ?? null);

            return redirect()->route('transaction.payments.show', $payment)
                ->with('success', $approve ? 'Pembayaran diverifikasi dan sisa tagihan diperbarui.' : 'Pembayaran ditolak.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal memverifikasi: ' . $e->getMessage());
        }
    }

    public function store(StorePaymentRequest $request)
    {
        try {
            $payment = $this->paymentService->processPayment($request->validated());

            // Pembayaran dicatat petugas dari halaman Tindak Lanjut Penagihan: kembali ke sana
            $visit = $request->filled('visit_id')
                ? CollectionVisit::where('billing_id', $payment->billing_id)->find($request->integer('visit_id'))
                : null;
            $redirect = $visit
                ? route('transaction.visits.show', $visit)
                : route('transaction.billings.show', $payment->billing_id);

            return redirect($redirect)->with('success', 'Pembayaran berhasil disubmit dan menunggu verifikasi.');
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
