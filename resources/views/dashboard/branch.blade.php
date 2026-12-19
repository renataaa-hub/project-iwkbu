@extends('layouts.app')

@section('title', 'Tunggakan ' . $branch->name)
@section('page-title', 'Tunggakan ' . $branch->name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">{{ $branch->name }}</li>
@endsection

@section('content')
<div class="mb-3 d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
    <a href="{{ route('dashboard') }}" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i> Dashboard</a>
    @can('companies.view')
        <a href="{{ route('master.companies.index', ['branch_id' => $branch->id]) }}" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-industry me-1"></i> Data perusahaan di cabang ini
        </a>
    @endcan
</div>

@include('dashboard.partials.kpis', ['overview' => $overview])

<div class="card">
    <div class="card-header">
        Perusahaan Penyebab Tunggakan di {{ $branch->name }}
        <small class="text-muted d-block">Diurutkan dari estimasi tunggakan terbesar. Klik perusahaan untuk melihat kendaraan yang menunggak.</small>
    </div>
    <div class="card-body p-0 p-md-2">
        @include('dashboard.partials.companies', ['companies' => $companies, 'branchId' => $branch->id])
    </div>
</div>

@include('dashboard.partials.breakdown', [
    'key' => 'branch',
    'aging' => $aging,
    'statuses' => $statuses,
    'types' => $types,
    'remarks' => $remarks,
])
@endsection
