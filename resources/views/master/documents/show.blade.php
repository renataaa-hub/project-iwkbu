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
                    <div class="d-flex">
                        <a href="{{ route('master.documents.index') }}" class="btn btn-secondary btn-sm mr-2">
                            <i class="fas fa-arrow-left mr-1"></i> Kembali
                        </a>

                        @if($document->status->value === \App\Enums\DocumentUploadStatus::COMPLETED->value)
                            <form action="{{ route('master.documents.execute', $document->id) }}" method="POST" id="form-execute-{{ $document->id }}">
                                @csrf
                                <button type="button" class="btn btn-primary btn-sm" onclick="confirmExecute('form-execute-{{ $document->id }}')">
                                    <i class="fas fa-sync mr-1"></i> Proses & Eksekusi Data
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </x-slot>

            @if($document->status->value === \App\Enums\DocumentUploadStatus::SYNCING->value)
                <div class="card-body border-bottom bg-light" id="progress-container">
                    <h5 class="fw-bold mb-3 text-primary"><i class="fas fa-cogs fa-spin mr-2"></i> Sedang Menyinkronkan Data...</h5>
                    <div class="progress mb-2" style="height: 25px; border-radius: 6px;">
                        <div id="sync-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary fw-bold" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
                    </div>
                    <div class="d-flex justify-content-between small text-muted font-weight-bold">
                        <span id="sync-progress-text">Memproses 0 dari {{ number_format($document->total_rows, 0, ',', '.') }} baris...</span>
                        <span id="sync-status-text"><i class="fas fa-circle-notch fa-spin mr-1"></i> Memuat status...</span>
                    </div>
                </div>
            @endif

            <div class="table-responsive">
                <x-datatable id="rows-table" :url="route('master.documents.show', $document->id)" :columns="[
                    ['data' => 'row_number', 'name' => 'row_number', 'label' => 'NO', 'width' => '5%', 'searchable' => false],
                    ['data' => 'nomor_polisi', 'name' => 'nomor_polisi', 'label' => 'NOMOR POLISI'],
                    ['data' => 'status_kendaraan', 'name' => 'status_kendaraan', 'label' => 'STATUS KENDARAAN'],
                    ['data' => 'kode_po', 'name' => 'kode_po', 'label' => 'KODE PO'],
                    ['data' => 'nama_po', 'name' => 'nama_po', 'label' => 'NAMA PO'],
                    ['data' => 'nama_cabang', 'name' => 'nama_cabang', 'label' => 'NAMA CABANG / WILAYAH'],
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
            text: "Data akan disinkronkan ke master data (Perusahaan, Cabang, Kendaraan, dll). Proses ini membutuhkan waktu yang cukup lama. Lanjutkan?",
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

    @if($document->status->value === \App\Enums\DocumentUploadStatus::SYNCING->value)
        document.addEventListener('DOMContentLoaded', function() {
            let checkProgress = setInterval(function() {
                fetch('{{ route('master.documents.progress', $document->id) }}')
                    .then(response => response.json())
                    .then(data => {
                        let progressBar = document.getElementById('sync-progress-bar');
                        let progressText = document.getElementById('sync-progress-text');
                        let statusText = document.getElementById('sync-status-text');
                        
                        if(progressBar) {
                            progressBar.style.width = data.percentage + '%';
                            progressBar.setAttribute('aria-valuenow', data.percentage);
                            progressBar.textContent = data.percentage + '%';
                        }
                        
                        if(progressText) {
                            progressText.textContent = `Memproses ${new Intl.NumberFormat('id-ID').format(data.processed_rows)} dari ${new Intl.NumberFormat('id-ID').format(data.total_rows)} baris...`;
                        }
                        
                        if(statusText) {
                            statusText.innerHTML = `<i class="fas fa-circle-notch fa-spin mr-1"></i> ${data.status_label}`;
                        }

                        if (data.status === 'SYNCED' || data.status === 'FAILED') {
                            clearInterval(checkProgress);
                            window.location.reload();
                        }
                    })
                    .catch(error => console.error('Error fetching progress:', error));
            }, 1000); // Check every 1 second
        });
    @endif
</script>
@endpush
