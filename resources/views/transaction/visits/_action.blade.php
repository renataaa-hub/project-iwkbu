<div class="d-flex justify-content-center" style="gap: 6px;">
    <a href="{{ route('transaction.visits.show', $visit) }}" class="btn btn-sm btn-info text-white" title="{{ $visit->isOngoing() ? 'Tindak Lanjut' : 'Lihat Detail' }}">
        <i class="fas {{ $visit->isOngoing() ? 'fa-tasks' : 'fa-eye' }}"></i>
    </a>
    @unless($visit->isOngoing())
        <a href="{{ route('transaction.visits.report', $visit) }}" class="btn btn-sm btn-danger" title="Unduh PDF (SPK + Foto)">
            <i class="fas fa-file-pdf"></i>
        </a>
    @endunless
</div>
