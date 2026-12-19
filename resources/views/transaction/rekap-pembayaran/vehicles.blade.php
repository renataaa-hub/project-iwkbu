@extends('layouts.app')

@section('title', 'Tipe Kendaraan — ' . $company->name)
@section('page-title', 'Tipe Kendaraan Belum Bayar')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('transaction.rekap-pembayaran.index') }}">Rekap Pembayaran</a></li>
    <li class="breadcrumb-item active">{{ $company->name }}</li>
@endsection

@push('styles')
<style>
    .vtype-card {
        transition: transform 0.18s ease, box-shadow 0.18s ease;
        border-left: 4px solid var(--danger);
        cursor: pointer;
    }
    .vtype-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0,0,0,0.1) !important;
    }
    .vtype-icon {
        width: 50px; height: 50px;
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }
    .arrears-badge {
        font-size: 11px;
        padding: 3px 8px;
        border-radius: 20px;
    }
</style>
@endpush

@section('content')

{{-- Breadcrumb Info --}}
<div class="row mb-3">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <a href="{{ route('transaction.rekap-pembayaran.index') }}" class="btn btn-sm btn-outline-secondary me-2">
                    <i class="fas fa-arrow-left me-1"></i>Kembali
                </a>
                <span class="text-muted" style="font-size: 13px;">Menampilkan tipe kendaraan yang memiliki tunggakan</span>
            </div>
        </div>
    </div>
</div>

{{-- Company Info Card --}}
<div class="card mb-4" style="border-left: 4px solid var(--primary);">
    <div class="card-body py-3">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-circle d-flex align-items-center justify-content-center bg-primary text-white"
                 style="width:56px; height:56px; font-size:22px; flex-shrink:0;">
                <i class="fas fa-industry"></i>
            </div>
            <div>
                <div class="fw-bold" style="font-size: 18px; color: var(--primary);">{{ $company->name }}</div>
                <div class="text-muted mt-1" style="font-size: 14px;">
                    Kode: {{ $company->code ?? '-' }}
                    @if($company->npwp) &nbsp;·&nbsp; NPWP: {{ $company->npwp }} @endif
                    @if($company->phone) &nbsp;·&nbsp; Telp: {{ $company->phone }} @endif
                </div>
            </div>
            <div class="ms-auto">
                <span class="badge bg-danger px-4 py-2 rounded-pill shadow-sm" style="font-size: 14px;">
                    {{ $vehicleTypes->sum('unpaid_count') }} Kendaraan Belum Bayar
                </span>
            </div>
        </div>
    </div>
</div>

{{-- Vehicle Type Cards --}}
@if($vehicleTypes->isEmpty())
<div class="text-center py-5 text-muted">
    <i class="fas fa-check-circle fa-3x mb-3 text-success"></i>
    <h6>Semua kendaraan sudah lunas</h6>
    <p>Tidak ada kendaraan {{ $company->name }} yang memiliki tunggakan saat ini.</p>
    <a href="{{ route('transaction.rekap-pembayaran.index') }}" class="btn btn-sm btn-secondary">
        <i class="fas fa-arrow-left me-1"></i>Kembali ke Daftar Perusahaan
    </a>
</div>
@else
<div class="row g-3">
    @foreach($vehicleTypes as $vtype)
    <div class="col-md-6 col-lg-4">
        <a href="{{ route('transaction.rekap-pembayaran.vehicle-list', [$company->id, $vtype->id]) }}"
           class="text-decoration-none">
            <div class="card h-100 vtype-card">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div class="vtype-icon bg-danger bg-opacity-10 text-danger">
                            <i class="fas fa-bus"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-bold" style="font-size: 16px; color: var(--text-primary);">
                                {{ $vtype->name }}
                            </div>
                            <small class="text-muted d-block mt-1">{{ $vtype->code ?? '-' }}</small>
                        </div>
                    </div>

                    <div class="row g-3" style="font-size: 13px;">
                        <div class="col-6">
                            <div class="text-muted mb-1">Kendaraan Menunggak</div>
                            <div class="fw-bold text-danger fs-5">{{ $vtype->unpaid_count }}</div>
                            <div class="text-muted">unit</div>
                        </div>
                        @if(($vtype->total_arrears ?? 0) > 0)
                        <div class="col-6">
                            <div class="text-muted mb-1">Total Tunggakan</div>
                            <div class="fw-bold text-warning fs-5">{{ $vtype->total_arrears }}</div>
                            <div class="text-muted">bulan</div>
                        </div>
                        @endif
                    </div>

                    <div class="mt-3 pt-3 border-top d-flex align-items-center justify-content-between">
                        <span class="text-muted" style="font-size: 12px;">
                            <i class="fas fa-mouse-pointer me-1"></i>Klik untuk lihat kendaraan
                        </span>
                        <i class="fas fa-chevron-right text-muted"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
    @endforeach
</div>
@endif

@endsection
