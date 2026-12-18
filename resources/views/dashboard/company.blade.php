@extends('layouts.app')

@php
    $nonOperating = \App\Services\Dashboard\ArrearsInsightService::NON_OPERATING_STATUSES;
@endphp

@section('title', 'Tunggakan ' . $company->name)
@section('page-title', 'Tunggakan ' . $company->name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    @if($branch)
        <li class="breadcrumb-item"><a href="{{ route('dashboard.branch', $branch) }}">{{ $branch->name }}</a></li>
    @endif
    <li class="breadcrumb-item active">{{ $company->name }}</li>
@endsection

@section('content')
<div class="mb-3 d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
    <a href="{{ $branch ? route('dashboard.branch', $branch) : route('dashboard') }}" class="btn btn-secondary btn-sm">
        <i class="fas fa-arrow-left me-1"></i> {{ $branch ? $branch->name : 'Dashboard' }}
    </a>
    <div class="d-flex flex-wrap" style="gap: 8px;">
        @if($branch)
            <a href="{{ route('dashboard.company', $company) }}" class="btn btn-outline-secondary btn-sm">Lihat semua cabang</a>
        @endif
        @can('vehicles.view')
            <a href="{{ route('master.vehicles.index', array_filter(['company_id' => $company->id, 'branch_id' => $branch?->id])) }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-bus me-1"></i> Data kendaraan
            </a>
        @endcan
    </div>
</div>

<div class="mb-3">
    <div class="text-muted">Kode PO {{ $company->code }}{{ $branch ? ' · ' . $branch->name : ' · semua cabang' }}</div>
</div>

@include('dashboard.partials.kpis', ['overview' => $overview])

@if($visits->isNotEmpty())
    <div class="card">
        <div class="card-header">Penagihan Lapangan</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <tbody>
                        @foreach($visits as $visit)
                            <tr>
                                <td class="ps-3"><span class="badge bg-{{ $visit->status->badge() }}">{{ $visit->status->label() }}</span></td>
                                <td>Dicetak {{ $visit->printed_at?->timezone(config('iwkbu.visit.timezone'))->format('d/m/Y') }}</td>
                                <td>{{ $visit->letter_number ?? 'SPK belum dibuat' }}</td>
                                <td class="text-end pe-3">
                                    @can($visit->isOngoing() ? 'visits.view' : 'visits.completed')
                                        <a href="{{ route('transaction.visits.show', $visit) }}">Lihat</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif

@include('dashboard.partials.breakdown', [
    'key' => 'company',
    'aging' => $aging,
    'statuses' => $statuses,
    'remarks' => $remarks,
])

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
        <span>Kendaraan yang Menunggak <span class="badge bg-danger">{{ $vehicles->count() }}</span></span>
        <input type="search" class="form-control form-control-sm" id="plateSearch" placeholder="Cari nopol…" style="max-width: 220px;">
    </div>
    <div class="card-body p-0">
        @if($vehicles->isEmpty())
            <p class="text-muted p-3 mb-0">Tidak ada kendaraan yang menunggak.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0" id="overdueTable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Nopol</th>
                            <th>Jenis</th>
                            <th>Status Kendaraan</th>
                            @unless($branch)<th>Cabang</th>@endunless
                            <th>Akhir Berlaku</th>
                            <th class="text-end">Menunggak</th>
                            <th class="text-end pe-3">Estimasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($vehicles as $vehicle)
                            <tr data-plate="{{ strtoupper($vehicle->plate_number) }}">
                                <td class="ps-3 fw-semibold text-nowrap">{{ $vehicle->plate_number }}</td>
                                <td class="text-nowrap">{{ $vehicle->vehicle_type ?? '-' }}</td>
                                <td class="text-nowrap">
                                    <span class="badge {{ in_array($vehicle->vehicle_status, $nonOperating, true) ? 'bg-warning text-dark' : 'bg-light text-dark border' }}">
                                        {{ $vehicle->vehicle_status ?? '-' }}
                                    </span>
                                </td>
                                @unless($branch)<td class="text-nowrap">{{ $vehicle->branch ?? '-' }}</td>@endunless
                                <td class="text-nowrap">{{ \Carbon\Carbon::parse($vehicle->expiry_date)->format('d/m/Y') }}</td>
                                <td class="text-end text-nowrap">{{ $vehicle->months_overdue }} bln</td>
                                <td class="text-end pe-3 text-nowrap text-danger">Rp {{ number_format($vehicle->arrears_amount, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    $('#plateSearch').on('input', function () {
        const keyword = this.value.trim().toUpperCase();
        $('#overdueTable tbody tr').each(function () {
            $(this).toggle(String($(this).data('plate')).indexOf(keyword) !== -1);
        });
    });
</script>
@endpush
