<div class="d-flex justify-content-center gap-1">
    <a href="{{ route('transaction.billings.show', $payment->billing_id) }}" class="btn btn-sm btn-info text-white" title="Lihat Detail Tagihan & Pembayaran">
        <i class="fas fa-eye"></i>
    </a>

    @can('payments.verify')
        @if($payment->status->value === 'pending')
        <button type="button" class="btn btn-sm btn-success" onclick="verifyPayment({{ $payment->id }})" title="Verifikasi Pembayaran">
            <i class="fas fa-check-circle"></i>
        </button>
        @endif
    @endcan

    @can('payments.delete')
        @if($payment->status->value === 'pending')
        <form action="{{ route('transaction.payments.destroy', $payment->id) }}" method="POST" id="form-delete-{{ $payment->id }}" class="d-inline">
            @csrf
            @method('DELETE')
            <button type="button" class="btn btn-sm btn-danger" onclick="confirmDelete('form-delete-{{ $payment->id }}', 'Apakah Anda yakin ingin membatalkan/menghapus pembayaran ini?')" title="Batalkan Pembayaran">
                <i class="fas fa-times"></i>
            </button>
        </form>
        @endif
    @endcan
</div>
