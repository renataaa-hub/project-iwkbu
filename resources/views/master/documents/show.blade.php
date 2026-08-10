@extends('layouts.app')

@section('title', 'Preview Data Kendaraan: ' . $document->original_filename)
@section('page-title', 'Preview Data')

@section('breadcrumb')
    <li class="breadcrumb-item">Master Data</li>
    <li class="breadcrumb-item"><a href="{{ route('master.documents.index') }}">Upload Kendaraan</a></li>
    <li class="breadcrumb-item active">Preview</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        @if($document->status->value === 'FAILED')
            <div class="alert alert-danger">
                <h5><i class="icon fas fa-ban"></i> Gagal Memproses File!</h5>
                {{ $document->error_message }}
            </div>
        @endif

        <x-card>
            <x-slot name="header">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="card-title fw-semibold">{{ $document->original_filename }}</h3>
                        <div class="text-muted small mt-1">
                            Diunggah oleh {{ $document->user->name ?? '-' }} pada {{ $document->uploaded_at->format('d M Y H:i') }} |
                            Status: <span class="badge bg-{{ $document->status->color() }}">{{ $document->status->label() }}</span> | 
                            Total Baris: {{ number_format($document->total_rows, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('master.documents.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left me-1"></i> Kembali
                        </a>

                        @if($document->status->value === \App\Enums\DocumentUploadStatus::COMPLETED->value)
                            <form action="{{ route('master.documents.execute', $document->id) }}" method="POST" id="form-execute-{{ $document->id }}">
                                @csrf
                                <button type="button" class="btn btn-primary btn-sm" onclick="confirmExecute('form-execute-{{ $document->id }}')">
                                    <i class="fas fa-sync me-1"></i> Proses & Eksekusi Data
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </x-slot>

            <div class="table-responsive">
                <x-datatable id="rows-table" :url="route('master.documents.show', $document->id)" :columns="[
                    ['data' => 'row_number', 'name' => 'row_number', 'label' => 'NO', 'width' => '5%', 'searchable' => false],
                    ['data' => 'nomor_polisi', 'name' => 'nomor_polisi', 'label' => 'NOMOR POLISI'],
                    ['data' => 'status_kendaraan', 'name' => 'status_kendaraan', 'label' => 'STATUS KENDARAAN'],
                    ['data' => 'kode_po', 'name' => 'kode_po', 'label' => 'KODE PO'],
                    ['data' => 'nama_po', 'name' => 'nama_po', 'label' => 'NAMA PO'],
                    ['data' => 'formula', 'name' => 'formula', 'label' => 'FORMULA'],
                    ['data' => 'tarif', 'name' => 'tarif', 'label' => 'TARIF', 'class' => 'text-end'],
                    ['data' => 'jenis_kendaraan', 'name' => 'jenis_kendaraan', 'label' => 'JENIS KENDARAAN'],
                    ['data' => 'tanggal_transaksi_terakhir', 'name' => 'tanggal_transaksi_terakhir', 'label' => 'TANGGAL TRANSAKSI TERAKHIR'],
                    ['data' => 'loket', 'name' => 'loket', 'label' => 'LOKET'],
                    ['data' => 'mulai_berlaku', 'name' => 'mulai_berlaku', 'label' => 'MULAI BERLAKU'],
                    ['data' => 'akhir_berlaku', 'name' => 'akhir_berlaku', 'label' => 'AKHIR BERLAKU'],
                    ['data' => 'status_lunas_iwkbu', 'name' => 'status_lunas_iwkbu', 'label' => 'STATUS LUNAS IWKBU'],
                    ['data' => 'jmlh_bulan_menunggak', 'name' => 'jmlh_bulan_menunggak', 'label' => 'JMLH BULAN MENUNGGAK', 'class' => 'text-center'],
                    ['data' => 'jmlh_rp_menunggak', 'name' => 'jmlh_rp_menunggak', 'label' => 'JMLH Rp MENUNGGAK', 'class' => 'text-end'],
                ]">
                </x-datatable>
            </div>
        </x-card>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function confirmExecute(formId) {
        Swal.fire({
            title: 'Eksekusi Data?',
            text: "Data akan disinkronkan ke master data (Perusahaan, Loket, Kendaraan, dll). Proses ini membutuhkan waktu yang cukup lama. Lanjutkan?",
            icon: 'info',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, Eksekusi',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById(formId).submit();
            }
        });
    }
</script>
@endpush
