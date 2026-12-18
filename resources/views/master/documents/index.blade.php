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
                        <div class="d-flex">
                            @can('data.reset')
                            <button type="button" class="btn btn-danger btn-sm mr-2" data-bs-toggle="modal" data-bs-target="#resetModal">
                                <i class="fas fa-trash-alt mr-1"></i> Reset Semua Data
                            </button>
                            @endcan
                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#uploadModal">
                                <i class="fas fa-upload mr-1"></i> Upload Excel Baru
                            </button>
                        </div>
                    @endcan
                </div>
            </x-slot>

            <div class="table-responsive">
                <x-datatable id="document-table" :url="route('master.documents.index')" :columns="[
                    ['data' => 'DT_RowIndex', 'name' => 'id', 'label' => 'No', 'width' => '5%', 'orderable' => true, 'searchable' => false],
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

{{-- Modal Reset Data --}}
@can('documents.upload')
<div class="modal fade" id="resetModal" tabindex="-1" aria-labelledby="resetModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="resetModalLabel">Konfirmasi Reset Data</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i> <strong>PERHATIAN!</strong>
                </div>
                <p>Apakah Anda yakin ingin <strong>mereset seluruh data operasional</strong> ke angka 0?</p>
                <p class="mb-0">Tindakan ini akan <strong>menghapus permanen</strong> seluruh data:</p>
                <ul>
                    <li>Semua Perusahaan & Cabang</li>
                    <li>Semua Kendaraan & Tarif</li>
                    <li>Semua Tagihan & Pembayaran</li>
                    <li>Semua Kunjungan On Going & Data Selesai (beserta SPK dan foto)</li>
                    <li>Riwayat Upload Excel</li>
                </ul>
                <p class="text-danger fw-bold mb-0">Tindakan ini tidak dapat dibatalkan!</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <form action="{{ route('master.documents.reset') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash-alt me-1"></i> Ya, Reset Semua Data Sekarang
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endcan

@endsection

@push('scripts')
<script>
    // Script khusus halaman jika dibutuhkan
</script>
@endpush
