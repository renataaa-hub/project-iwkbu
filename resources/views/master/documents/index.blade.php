@extends('layouts.app')

@section('title', 'Data Kendaraan Excel')
@section('page-title', 'Data Kendaraan Excel')

@section('breadcrumb')
    <li class="breadcrumb-item">Master Data</li>
    <li class="breadcrumb-item active">Upload Kendaraan</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <x-card>
            <x-slot name="header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title fw-semibold">Riwayat Upload Data Kendaraan</h3>
                    @can('documents.upload')
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#uploadModal">
                            <i class="fas fa-upload me-1"></i> Upload Excel Baru
                        </button>
                    @endcan
                </div>
            </x-slot>

            <div class="table-responsive">
                <x-datatable id="document-table" :url="route('master.documents.index')" :columns="[
                    ['data' => 'DT_RowIndex', 'name' => 'id', 'label' => 'No', 'width' => '5%', 'orderable' => false, 'searchable' => false],
                    ['data' => 'original_filename', 'name' => 'original_filename', 'label' => 'Nama File', 'width' => '30%'],
                    ['data' => 'total_rows', 'name' => 'total_rows', 'label' => 'Total Baris', 'width' => '10%', 'class' => 'text-center'],
                    ['data' => 'status', 'name' => 'status', 'label' => 'Status', 'width' => '15%', 'class' => 'text-center'],
                    ['data' => 'user_name', 'name' => 'user.name', 'label' => 'Diunggah Oleh', 'width' => '15%'],
                    ['data' => 'uploaded_at', 'name' => 'uploaded_at', 'label' => 'Tanggal Upload', 'width' => '15%'],
                    ['data' => 'action', 'name' => 'action', 'label' => 'Aksi', 'width' => '10%', 'orderable' => false, 'searchable' => false, 'class' => 'text-center']
                ]">
                </x-datatable>
            </div>
        </x-card>
    </div>
</div>

{{-- Modal Upload --}}
@include('components.upload-form')

@endsection

@push('scripts')
<script>
    // Script khusus halaman jika dibutuhkan
</script>
@endpush
