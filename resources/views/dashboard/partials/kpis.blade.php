{{-- Ringkasan tunggakan. $overview dari ArrearsInsightService::overview() --}}
<div class="row">
    <div class="col-lg-3 col-sm-6 col-12 mb-3">
        <div class="p-3 bg-white rounded shadow-sm h-100" style="border-left: 4px solid #b42318;">
            <p class="text-muted mb-1 small fw-bold text-uppercase">Estimasi Tunggakan</p>
            <h4 class="mb-0 fw-bold text-danger text-nowrap">Rp {{ number_format($overview['amount'], 0, ',', '.') }}</h4>
            <small class="text-secondary">{{ number_format($overview['companies'], 0, ',', '.') }} perusahaan menunggak</small>
        </div>
    </div>
    <div class="col-lg-3 col-6 mb-3">
        <div class="p-3 bg-white rounded shadow-sm h-100" style="border-left: 4px solid #d9622b;">
            <p class="text-muted mb-1 small fw-bold text-uppercase">Kendaraan Menunggak</p>
            <h4 class="mb-0 fw-bold">{{ number_format($overview['overdue'], 0, ',', '.') }}</h4>
            <small class="text-secondary"><strong>{{ $overview['overdue_pct'] }}%</strong> dari {{ number_format($overview['fleet'], 0, ',', '.') }} kendaraan</small>
        </div>
    </div>
    <div class="col-lg-3 col-6 mb-3">
        <div class="p-3 bg-white rounded shadow-sm h-100" style="border-left: 4px solid #0067b1;">
            <p class="text-muted mb-1 small fw-bold text-uppercase">Lama Menunggak</p>
            <h4 class="mb-0 fw-bold">{{ $overview['avg_months'] }} <small class="fs-6">bln</small></h4>
            <small class="text-secondary">rata-rata · terlama {{ $overview['max_months'] }} bulan</small>
        </div>
    </div>
    <div class="col-lg-3 col-sm-6 col-12 mb-3">
        <div class="p-3 bg-white rounded shadow-sm h-100" style="border-left: 4px solid #e0a43a;">
            <p class="text-muted mb-1 small fw-bold text-uppercase">Jatuh Tempo 30 Hari</p>
            <h4 class="mb-0 fw-bold">{{ number_format($overview['due_soon'], 0, ',', '.') }}</h4>
            <small class="text-secondary">kendaraan akan menunggak bila tidak diperpanjang</small>
        </div>
    </div>
</div>
@if($overview['overdue_non_operating'] > 0)
    <div class="alert alert-light border small mb-3">
        <i class="fas fa-lightbulb text-warning me-1"></i>
        <strong>{{ number_format($overview['overdue_non_operating'], 0, ',', '.') }}</strong> dari kendaraan yang menunggak berstatus
        rusak, cadangan, atau mutasi di data Excel. Kendaraan ini kemungkinan tidak beroperasi, jadi perlu diverifikasi
        di lapangan (lewat tab On Going) sebelum ditagih penuh.
    </div>
@endif
