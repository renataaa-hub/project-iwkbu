<div class="d-flex justify-content-center" style="gap: 6px;">
    @if($payment->status === \App\Enums\PaymentStatus::PENDING && auth()->user()->can('payments.verify'))
        <a href="{{ route('transaction.payments.show', $payment) }}" class="btn btn-sm btn-success text-nowrap" title="Periksa & Verifikasi">
            <i class="fas fa-check-circle me-1"></i> Verifikasi
        </a>
    @else
        <a href="{{ route('transaction.payments.show', $payment) }}" class="btn btn-sm btn-info text-white" title="Detail Pembayaran">
            <i class="fas fa-eye"></i>
        </a>
    @endif

    @can('payments.delete')
        @if($payment->status === \App\Enums\PaymentStatus::PENDING)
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
