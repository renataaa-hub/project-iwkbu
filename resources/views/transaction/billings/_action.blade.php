<div class="d-flex justify-content-center" style="gap: 10px;">
    @can('billings.view')
        <a href="{{ route('transaction.billings.show', $billing->id) }}" class="btn btn-sm btn-info text-white mr-2" title="Lihat Detail">
            <i class="fas fa-eye"></i>
        </a>
    @endcan

    @can('billings.delete')
        @if(!in_array($billing->status, [\App\Enums\BillingStatus::PAID, \App\Enums\BillingStatus::CANCELLED], true) && $billing->paid_amount == 0 && !$billing->collectionVisit)
        <form action="{{ route('transaction.billings.destroy', $billing->id) }}" method="POST" id="form-delete-{{ $billing->id }}" class="d-inline">
            @csrf
            @method('DELETE')
            <button type="button" class="btn btn-sm btn-danger" onclick="confirmDelete('form-delete-{{ $billing->id }}', 'Apakah Anda yakin ingin membatalkan tagihan {{ $billing->billing_number }}?')" title="Batalkan Tagihan">
                <i class="fas fa-times"></i>
            </button>
        </form>
        @endif
    @endcan
</div>
