@extends('layouts.app')

@section('title', 'Rekap Pembayaran')
@section('page-title', 'Rekap Pembayaran')

@section('breadcrumb')
    <li class="breadcrumb-item active">Rekap Pembayaran</li>
@endsection

@push('styles')
<style>
    .company-card {
        transition: transform 0.18s ease, box-shadow 0.18s ease;
        border-left: 4px solid transparent;
    }
    .company-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0,0,0,0.1) !important;
    }
    .company-card.has-unpaid {
        border-left-color: var(--danger);
    }
    .company-card.all-paid {
        border-left-color: var(--success);
    }
    .stat-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    .stat-pill.danger { background: #fff5f5; color: var(--danger); border: 1px solid #fed7d7; }
    .stat-pill.success { background: #f0fff4; color: var(--success); border: 1px solid #c6f6d5; }
    .stat-pill.info { background: #ebf8ff; color: var(--info); border: 1px solid #bee3f8; }
    .search-box { max-width: 300px; }
    .badge-count {
        font-size: 11px;
        padding: 3px 8px;
    }
    .empty-state {
        padding: 60px 20px;
        text-align: center;
        color: var(--text-muted);
    }
    .empty-state i { font-size: 48px; margin-bottom: 16px; opacity: 0.4; }
</style>
@endpush

@section('content')

{{-- Page Header --}}
<div class="row mb-3">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="mb-1 fw-semibold" style="color: var(--primary);">
                    <i class="fas fa-receipt me-2"></i>Rekap Pembayaran IWKBU
                </h5>
                <p class="text-muted mb-0" style="font-size: 13px;">
                    Klik perusahaan untuk melihat kendaraan yang belum membayar dan mencatat pembayaran secara manual.
                </p>
            </div>
            {{-- Summary Badges --}}
            <div class="d-flex gap-2 flex-wrap">
                <span class="stat-pill danger">
                    <i class="fas fa-exclamation-circle"></i>
                    {{ $companies->where('unpaid_vehicles', '>', 0)->count() }} Perusahaan Menunggak
                </span>
                <span class="stat-pill success">
                    <i class="fas fa-check-circle"></i>
                    {{ $companies->where('unpaid_vehicles', 0)->count() }} Perusahaan Lunas
                </span>
            </div>
        </div>
    </div>
</div>

{{-- Flash Messages --}}
@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif
@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

{{-- Search & Filter --}}
<div class="card mb-3">
    <div class="card-body py-2">
        <div class="d-flex gap-2 align-items-center flex-wrap">
            <div class="input-group search-box">
                <span class="input-group-text bg-white border-end-0">
                    <i class="fas fa-search text-muted" style="font-size:12px;"></i>
                </span>
                <input type="text" id="searchCompany" class="form-control border-start-0"
                    placeholder="Cari perusahaan..." style="font-size: 13px;">
            </div>
            <div class="ms-auto d-flex gap-2">
                <button class="btn btn-sm btn-outline-danger" id="filterUnpaid">
                    <i class="fas fa-filter me-1"></i>Hanya Menunggak
                </button>
                <button class="btn btn-sm btn-outline-secondary d-none" id="filterAll">
                    <i class="fas fa-list me-1"></i>Tampilkan Semua
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Company Cards --}}
<div class="row g-3" id="companyGrid">
    @forelse($companies as $company)
    <div class="col-md-6 col-lg-4 company-item"
         data-name="{{ strtolower($company->name) }}"
         data-unpaid="{{ $company->unpaid_vehicles }}">
        <div class="card h-100 company-card {{ $company->unpaid_vehicles > 0 ? 'has-unpaid' : 'all-paid' }}">
            <div class="card-body p-4">
                {{-- Header --}}
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="flex-grow-1 me-2">
                        <h6 class="card-title mb-1 fw-bold" style="font-size: 15px; line-height: 1.4;">
                            {{ $company->name }}
                        </h6>
                        <small class="text-muted d-block mt-1">{{ $company->code ?? '-' }}</small>
                    </div>
                    @if($company->unpaid_vehicles > 0)
                        <span class="badge bg-danger badge-count">
                            {{ $company->unpaid_vehicles }} belum bayar
                        </span>
                    @else
                        <span class="badge bg-success badge-count">
                            <i class="fas fa-check me-1"></i>Lunas
                        </span>
                    @endif
                </div>

                {{-- Stats --}}
                <div class="row g-2 mb-4" style="font-size: 13px;">
                    <div class="col-6">
                        <div class="text-muted">Total Kendaraan</div>
                        <div class="fw-semibold">{{ $company->total_vehicles ?? 0 }} unit</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted">Belum Bayar</div>
                        <div class="fw-semibold {{ $company->unpaid_vehicles > 0 ? 'text-danger' : 'text-success' }}">
                            {{ $company->unpaid_vehicles ?? 0 }} unit
                        </div>
                    </div>
                    @if(($company->total_arrears_months ?? 0) > 0)
                    <div class="col-12 mt-1">
                        <div class="text-muted">Total Tunggakan</div>
                        <div class="fw-semibold text-warning">
                            <i class="fas fa-clock me-1" style="font-size:11px;"></i>
                            {{ $company->total_arrears_months }} bulan
                        </div>
                    </div>
                    @endif
                </div>

                {{-- Action --}}
                @if($company->unpaid_vehicles > 0)
                    <a href="{{ route('transaction.rekap-pembayaran.vehicles', $company->id) }}"
                       class="btn btn-danger btn-sm w-100">
                        <i class="fas fa-arrow-right me-1"></i>Lihat Tunggakan
                    </a>
                @else
                    <a href="{{ route('transaction.rekap-pembayaran.vehicles', $company->id) }}"
                       class="btn btn-outline-secondary btn-sm w-100">
                        <i class="fas fa-history me-1"></i>Lihat Riwayat
                    </a>
                @endif
            </div>
        </div>
    </div>
    @empty
    <div class="col-12">
        <div class="empty-state">
            <i class="fas fa-building d-block"></i>
            <h6>Belum ada data perusahaan</h6>
            <p class="text-muted">Tambahkan perusahaan terlebih dahulu di Master Data.</p>
        </div>
    </div>
    @endforelse
</div>

{{-- No result placeholder --}}
<div id="noResult" class="d-none">
    <div class="empty-state">
        <i class="fas fa-search d-block"></i>
        <h6>Perusahaan tidak ditemukan</h6>
        <p class="text-muted">Coba kata kunci yang berbeda.</p>
    </div>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('searchCompany');
    const filterUnpaidBtn = document.getElementById('filterUnpaid');
    const filterAllBtn = document.getElementById('filterAll');
    const items = document.querySelectorAll('.company-item');
    const noResult = document.getElementById('noResult');
    let showOnlyUnpaid = false;

    function filterItems() {
        const keyword = searchInput.value.toLowerCase();
        let visible = 0;

        items.forEach(item => {
            const nameMatch = item.dataset.name.includes(keyword);
            const unpaidMatch = !showOnlyUnpaid || parseInt(item.dataset.unpaid) > 0;
            const show = nameMatch && unpaidMatch;
            item.classList.toggle('d-none', !show);
            if (show) visible++;
        });

        noResult.classList.toggle('d-none', visible > 0);
    }

    searchInput.addEventListener('input', filterItems);

    filterUnpaidBtn.addEventListener('click', function () {
        showOnlyUnpaid = true;
        filterUnpaidBtn.classList.add('d-none');
        filterAllBtn.classList.remove('d-none');
        filterItems();
    });

    filterAllBtn.addEventListener('click', function () {
        showOnlyUnpaid = false;
        filterAllBtn.classList.add('d-none');
        filterUnpaidBtn.classList.remove('d-none');
        filterItems();
    });
});
</script>
@endpush
