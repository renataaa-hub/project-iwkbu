@extends('layouts.app')

@php
    $tz = config('iwkbu.visit.timezone');
    $tzLabel = config('iwkbu.visit.timezone_label');
    $remarkedCount = $visit->vehicles->whereNotNull('remark')->count();
    $missing = $visit->isOngoing() ? $visit->missingRequirements() : [];
@endphp

@section('title', 'Kunjungan ' . ($visit->company?->name ?? ''))
@section('page-title', $visit->isOngoing() ? 'Tindak Lanjut Penagihan' : 'Detail Penagihan Selesai')

@section('breadcrumb')
    <li class="breadcrumb-item active">Penagihan</li>
    @if($visit->isOngoing())
        <li class="breadcrumb-item"><a href="{{ route('transaction.visits.ongoing') }}">On Going</a></li>
    @else
        <li class="breadcrumb-item"><a href="{{ route('transaction.visits.completed') }}">Data Selesai</a></li>
    @endif
    <li class="breadcrumb-item active">{{ $visit->company?->name }}</li>
@endsection

@push('styles')
<style>
    .step-number {
        width: 28px; height: 28px; border-radius: 50%;
        display: inline-flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 13px; margin-right: 8px;
        background: var(--border-color); color: var(--text-secondary);
    }
    .step-number.done { background: var(--success); color: #fff; }
    .photo-card img { width: 100%; height: 200px; object-fit: cover; border-radius: 6px 6px 0 0; }
    .vehicle-row.saving { opacity: .6; }
    .remark-select { min-width: 150px; }

    /* Kamera layar penuh */
    .camera-view {
        position: fixed; inset: 0; z-index: 2000; background: #000;
        display: flex; flex-direction: column;
    }
    .camera-stage { position: relative; flex: 1 1 auto; min-height: 0; overflow: hidden; }
    .camera-stage video, .camera-stage canvas {
        position: absolute; inset: 0; width: 100%; height: 100%; object-fit: contain;
    }
    /* Ukuran & posisi diatur JS agar sama dengan cap di foto (lebar foto / 70) */
    .camera-stamp {
        position: absolute; color: #fff; background: rgba(0, 0, 0, .6);
        line-height: 1.2; white-space: nowrap; overflow: hidden; pointer-events: none;
        font-family: "DejaVu Sans", Verdana, sans-serif;
    }
    .camera-close {
        position: absolute; top: calc(12px + env(safe-area-inset-top)); right: 12px;
        width: 44px; height: 44px; border-radius: 50%; border: 0;
        background: rgba(0, 0, 0, .5); color: #fff; font-size: 20px;
    }
    .camera-controls { flex: 0 0 auto; padding: 12px 16px calc(16px + env(safe-area-inset-bottom)); }
    .camera-message { color: #f6e05e; text-align: center; font-size: 13px; min-height: 18px; margin-bottom: 8px; }
    .camera-shutter {
        width: 72px; height: 72px; border-radius: 50%;
        border: 5px solid rgba(255, 255, 255, .5); background: #fff; background-clip: padding-box;
    }
    .camera-shutter:disabled { opacity: .35; }
</style>
@endpush

@section('content')
<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
    <a href="{{ $visit->isOngoing() ? route('transaction.visits.ongoing') : route('transaction.visits.completed') }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Kembali
    </a>
    @unless($visit->isOngoing())
        <a href="{{ route('transaction.visits.report', $visit) }}" class="btn btn-danger">
            <i class="fas fa-file-pdf me-1"></i> Unduh PDF (SPK + Foto Kunjungan)
        </a>
    @endunless
</div>

{{-- Ringkasan perusahaan & tagihan --}}
<x-card>
    <div class="row">
        <div class="col-md-6 mb-3 mb-md-0">
            <span class="badge bg-{{ $visit->status->badge() }} mb-2">{{ $visit->status->label() }}</span>
            <h4 class="fw-bold mb-1">{{ $visit->company?->name ?? '-' }}</h4>
            <div class="text-muted">Kode PO {{ $visit->company?->code ?? '-' }}</div>
            <div class="text-muted">{{ $visit->company?->address ?: 'Alamat belum diisi' }}</div>
        </div>
        <div class="col-md-6">
            <table class="table table-sm table-borderless mb-0">
                <tr>
                    <td class="text-muted" style="width: 40%">No. Tagihan</td>
                    <td>
                        @can('billings.view')
                            <a href="{{ route('transaction.billings.show', $visit->billing_id) }}">{{ $visit->billing?->billing_number }}</a>
                        @else
                            {{ $visit->billing?->billing_number }}
                        @endcan
                    </td>
                </tr>
                <tr><td class="text-muted">Total Tagihan</td><td>{{ $visit->billing?->formatted_total }}</td></tr>
                <tr><td class="text-muted">Sisa Tagihan</td><td class="fw-semibold text-danger">{{ $visit->billing?->formatted_outstanding }}</td></tr>
                <tr><td class="text-muted">Dicetak</td><td>{{ $visit->printed_at?->timezone($tz)->format('d/m/Y H:i') }} {{ $tzLabel }} oleh {{ $visit->printedBy?->name ?? '-' }}</td></tr>
                @unless($visit->isOngoing())
                    <tr><td class="text-muted">Diselesaikan</td><td>{{ $visit->completed_at?->timezone($tz)->format('d/m/Y H:i') }} {{ $tzLabel }} oleh {{ $visit->completedBy?->name ?? '-' }}</td></tr>
                @endunless
            </table>

            @if($visit->billing?->payments->isNotEmpty())
                <div class="border-top pt-2 mt-2">
                    <div class="fw-semibold fs-sm mb-1">Riwayat Pembayaran</div>
                    @foreach($visit->billing->payments->sortByDesc('payment_date') as $payment)
                        <div class="d-flex justify-content-between align-items-center fs-sm py-1 flex-wrap" style="gap: 4px;">
                            <a href="{{ route('transaction.payments.show', $payment) }}">{{ $payment->payment_date?->format('d/m/Y') }} · {{ $payment->formatted_amount }}</a>
                            <span class="badge bg-{{ $payment->status->badge() }}">{{ $payment->status->label() }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            @if($canPay)
                <button type="button" class="btn btn-success btn-sm mt-2" data-bs-toggle="modal" data-bs-target="#paymentModal">
                    <i class="fas fa-money-bill-wave me-1"></i> Catat Pembayaran
                </button>
            @endif
        </div>
    </div>
</x-card>

<div class="row">
    {{-- 1. SPK --}}
    <div class="col-lg-6">
        <x-card>
            <x-slot name="header">
                <h3 class="card-title fw-semibold d-flex align-items-center">
                    <span class="step-number {{ $visit->hasLetter() ? 'done' : '' }}">1</span> Surat Perintah Kerja (SPK)
                </h3>
            </x-slot>

            @if($visit->hasLetter())
                <table class="table table-sm table-borderless mb-3">
                    <tr><td class="text-muted" style="width: 40%">Nomor</td><td class="fw-semibold">{{ $visit->letter_number }}</td></tr>
                    <tr><td class="text-muted">Tanggal Surat</td><td>{{ $visit->letter_date?->locale('id')->translatedFormat('d F Y') }}</td></tr>
                    <tr><td class="text-muted">Tanggal Kunjungan</td><td>{{ $visit->visit_date?->locale('id')->translatedFormat('d F Y') }}</td></tr>
                    <tr>
                        <td class="text-muted">Petugas</td>
                        <td>
                            @foreach($visit->officers ?? [] as $officer)
                                <div>{{ $officer['name'] }}@if(!empty($officer['nip'])) <small class="text-muted">(NIP {{ $officer['nip'] }})</small>@endif</div>
                            @endforeach
                        </td>
                    </tr>
                    <tr><td class="text-muted">Pemberi Perintah</td><td>{{ $visit->signer_name }} — {{ $visit->signer_position }}</td></tr>
                </table>
            @else
                <p class="text-muted">SPK belum dibuat. Ketik SPK terlebih dahulu, cetak sebagai PDF, lalu bawa ke perusahaan untuk ditandatangani dan distempel.</p>
            @endif

            <div class="d-flex flex-wrap" style="gap: 8px;">
                @if($canManage)
                    <a href="{{ route('transaction.visits.letter.edit', $visit) }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-keyboard me-1"></i> {{ $visit->hasLetter() ? 'Ubah SPK' : 'Ketik SPK' }}
                    </a>
                @endif
                @if($visit->hasLetter())
                    <a href="{{ route('transaction.visits.letter.pdf', $visit) }}" target="_blank" class="btn btn-outline-danger btn-sm">
                        <i class="fas fa-print me-1"></i> Cetak SPK (PDF)
                    </a>
                @endif
            </div>
        </x-card>
    </div>

    {{-- 2. SPK bertanda tangan --}}
    <div class="col-lg-6">
        <x-card>
            <x-slot name="header">
                <h3 class="card-title fw-semibold d-flex align-items-center">
                    <span class="step-number {{ $visit->hasSignedLetter() ? 'done' : '' }}">2</span> SPK Bertanda Tangan &amp; Stempel Perusahaan
                </h3>
            </x-slot>

            @if($visit->hasSignedLetter())
                <div class="d-flex align-items-center mb-3 p-2 border rounded bg-light">
                    <i class="fas {{ $visit->signedLetterIsPdf() ? 'fa-file-pdf text-danger' : 'fa-file-image text-primary' }} fa-2x me-3"></i>
                    <div class="flex-grow-1">
                        <a href="{{ route('transaction.visits.signed-letter.show', $visit) }}" target="_blank" class="fw-semibold">{{ $visit->signed_letter_name }}</a>
                        <div class="text-muted fs-sm">
                            Diunggah {{ $visit->signed_letter_uploaded_at?->timezone($tz)->format('d/m/Y H:i') }} {{ $tzLabel }} oleh {{ $visit->signedLetterUploadedBy?->name ?? '-' }}
                        </div>
                    </div>
                </div>
            @elseif(!$canManage)
                <p class="text-muted">Belum diunggah.</p>
            @endif

            @if($canManage)
                @if($visit->hasLetter())
                    <form action="{{ route('transaction.visits.signed-letter.store', $visit) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <label class="form-label">{{ $visit->hasSignedLetter() ? 'Ganti file' : 'Unggah hasil scan / foto SPK yang sudah ditandatangani dan distempel basah' }}</label>
                        <div class="input-group">
                            <input type="file" name="signed_letter" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                            <button type="submit" class="btn btn-primary"><i class="fas fa-upload me-1"></i> Unggah</button>
                        </div>
                        <small class="text-muted">Format PDF/JPG/PNG, maksimal {{ (int) (config('iwkbu.visit.max_signed_letter_size') / 1024) }} MB.</small>
                    </form>
                @else
                    <p class="text-muted mb-0"><i class="fas fa-lock me-1"></i> Buat SPK terlebih dahulu.</p>
                @endif
            @endif
        </x-card>
    </div>
</div>

{{-- 3. Foto kunjungan --}}
<x-card>
    <x-slot name="header">
        <h3 class="card-title fw-semibold d-flex align-items-center">
            <span class="step-number {{ $visit->photos->isNotEmpty() ? 'done' : '' }}">3</span> Foto Kunjungan
            <span class="badge bg-secondary ms-2">{{ $visit->photos->count() }}</span>
        </h3>
    </x-slot>

    @if($canManage)
        <div class="border rounded p-3 mb-3 bg-light">
            <button type="button" class="btn btn-primary w-100 py-2 mb-2" id="openCameraBtn">
                <i class="fas fa-camera me-1"></i> Buka Kamera
            </button>
            <small class="text-muted d-block mb-2">
                Tanggal, jam, koordinat, nama perusahaan, dan petugas tampil langsung di layar saat membidik,
                dan tercetak di foto persis seperti yang terlihat.
            </small>

            <a class="fs-sm" data-bs-toggle="collapse" href="#photoForm" role="button" aria-expanded="false" aria-controls="photoForm">
                <i class="fas fa-images me-1"></i> Atau unggah dari galeri (foto yang sudah ber-GPS)
            </a>
            <form action="{{ route('transaction.visits.photos.store', $visit) }}" method="POST" enctype="multipart/form-data" id="photoForm" class="collapse mt-2">
                @csrf
                <input type="hidden" name="latitude" id="latitude">
                <input type="hidden" name="longitude" id="longitude">
                <input type="hidden" name="accuracy" id="accuracy">
                <input type="hidden" name="captured_at" id="capturedAt">
                <div class="row g-2 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label">Foto <span class="text-danger">*</span></label>
                        <input type="file" name="photo" id="photoInput" class="form-control" accept="image/jpeg,image/png" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Keterangan Foto</label>
                        <input type="text" name="caption" id="photoCaption" class="form-control" maxlength="255" placeholder="Contoh: Kantor PO tampak depan">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-outline-primary w-100"><i class="fas fa-upload me-1"></i> Unggah Foto</button>
                    </div>
                </div>
                <div id="locationStatus" class="fs-sm mt-2 text-muted"><i class="fas fa-spinner fa-spin me-1"></i> Mendeteksi lokasi perangkat…</div>
                <small class="text-muted d-block">
                    Tanggal, jam, dan koordinat diambil dari metadata GPS foto bila ada, jika tidak dari lokasi perangkat saat unggah,
                    lalu dicetak pada foto setelah diunggah.
                </small>
            </form>
        </div>

        {{-- Kamera di aplikasi: cap tanggal, jam, dan lokasi tampil langsung di layar saat membidik --}}
        <div id="cameraView" class="camera-view d-none" aria-modal="true" role="dialog">
            <div class="camera-stage" id="cameraStage">
                <video id="cameraVideo" playsinline autoplay muted></video>
                <canvas id="cameraShot" class="d-none"></canvas>
                <div class="camera-stamp" id="cameraStamp">
                    <div class="fw-bold" id="stampTime">&nbsp;</div>
                    <div id="stampCoords">Koordinat: mencari lokasi GPS…</div>
                    <div>Perusahaan: {{ $visit->company?->name ?? '-' }}</div>
                    <div>Petugas: {{ auth()->user()->name }}</div>
                </div>
            </div>
            <button type="button" class="camera-close" id="closeCameraBtn" aria-label="Tutup kamera"><i class="fas fa-times"></i></button>
            <div class="camera-controls">
                <div id="cameraMessage" class="camera-message"></div>
                <div id="liveControls" class="d-flex justify-content-center">
                    <button type="button" class="camera-shutter" id="shutterBtn" aria-label="Ambil foto" disabled></button>
                </div>
                <div id="reviewControls" class="d-none">
                    <input type="text" class="form-control form-control-sm mb-2" id="cameraCaption" maxlength="255" placeholder="Keterangan foto (opsional), mis. Kantor PO tampak depan">
                    <div class="d-flex" style="gap: 8px;">
                        <button type="button" class="btn btn-light flex-fill" id="retakeBtn"><i class="fas fa-redo me-1"></i> Ulangi</button>
                        <button type="button" class="btn btn-success flex-fill" id="usePhotoBtn"><i class="fas fa-check me-1"></i> Gunakan Foto</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if($visit->photos->isEmpty())
        <p class="text-muted mb-0">Belum ada foto kunjungan.</p>
    @else
        <div class="row">
            @foreach($visit->photos as $photo)
                <div class="col-md-6 col-xl-4 mb-3">
                    <div class="card photo-card h-100 mb-0">
                        <a href="{{ route('transaction.visits.photos.show', [$visit, $photo]) }}" target="_blank">
                            <img src="{{ route('transaction.visits.photos.show', [$visit, $photo]) }}" alt="Foto kunjungan" loading="lazy">
                        </a>
                        <div class="card-body p-2 fs-sm">
                            @if($photo->caption)<div class="fw-semibold mb-1">{{ $photo->caption }}</div>@endif
                            <div><i class="far fa-clock me-1 text-muted"></i>{{ $photo->taken_at?->timezone($tz)->locale('id')->translatedFormat('d M Y H:i:s') }} {{ $tzLabel }}</div>
                            <div>
                                <i class="fas fa-map-marker-alt me-1 text-danger"></i>
                                @if($photo->maps_url)
                                    <a href="{{ $photo->maps_url }}" target="_blank" rel="noopener">{{ $photo->coordinates_label }}</a>
                                @else
                                    {{ $photo->coordinates_label }}
                                @endif
                                @if($photo->accuracy) <span class="text-muted">(±{{ round($photo->accuracy) }} m)</span>@endif
                            </div>
                            <div class="text-muted">Sumber: {{ $photo->location_source_label }} · {{ $photo->uploadedBy?->name ?? '-' }}</div>
                        </div>
                        @if($canManage)
                            <div class="card-footer p-2 text-end">
                                <form action="{{ route('transaction.visits.photos.destroy', [$visit, $photo]) }}" method="POST" id="delete-photo-{{ $photo->id }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="confirmDelete('delete-photo-{{ $photo->id }}', 'Hapus foto kunjungan ini?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-card>

{{-- 4. Kendaraan --}}
<x-card>
    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
            <h3 class="card-title fw-semibold d-flex align-items-center mb-0">
                <span class="step-number {{ $visit->vehicles->isNotEmpty() && $remarkedCount === $visit->vehicles->count() ? 'done' : '' }}">4</span>
                Kendaraan Perusahaan
                <span class="badge bg-info ms-2" id="remarkCounter">{{ $remarkedCount }}/{{ $visit->vehicles->count() }} berketerangan</span>
            </h3>
            <input type="search" id="vehicleSearch" class="form-control form-control-sm" style="max-width: 240px;" placeholder="Cari nopol…">
        </div>
    </x-slot>

    @if($canManage && $visit->vehicles->isNotEmpty())
        <div class="border rounded bg-light p-2 mb-3" id="bulkRemark">
            <div class="fw-semibold fs-sm mb-2"><i class="fas fa-layer-group me-1"></i> Isi semua kendaraan sekaligus</div>
            <div class="row g-2 align-items-center">
                <div class="col-md-3">
                    <select class="form-select form-select-sm" id="bulkRemarkSelect">
                        @foreach($remarks as $remark)
                            <option value="{{ $remark->value }}" @selected($remark === \App\Enums\VisitVehicleRemark::SUDAH_BAYAR)>{{ $remark->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <input type="text" class="form-control form-control-sm" id="bulkNotes" maxlength="500" placeholder="Catatan untuk semua (opsional)">
                </div>
                <div class="col-md-3">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" id="bulkOnlyEmpty" checked>
                        <label class="form-check-label fs-sm" for="bulkOnlyEmpty">Hanya yang belum diisi</label>
                    </div>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="button" class="btn btn-sm btn-success" id="bulkApplyBtn"><i class="fas fa-check-double me-1"></i> Terapkan</button>
                </div>
            </div>
        </div>
    @endif

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0" id="vehicleTable">
            <thead class="table-light">
                <tr>
                    <th style="width: 14%">Nopol</th>
                    <th class="d-none d-md-table-cell">Jenis Kendaraan</th>
                    <th class="d-none d-md-table-cell">Cabang / Wilayah</th>
                    <th class="d-none d-md-table-cell text-end">Tagihan</th>
                    <th style="width: 34%">Keterangan &amp; Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($visit->vehicles as $item)
                    <tr class="vehicle-row" data-plate="{{ strtoupper($item->plate_number) }}" data-url="{{ route('transaction.visits.vehicles.update', [$visit, $item]) }}">
                        <td>
                            <span class="fw-semibold text-nowrap">{{ $item->plate_number }}</span>
                            {{-- Di layar HP kolom jenis kendaraan disembunyikan, jadi ditampilkan di sini --}}
                            <small class="d-block d-md-none text-muted">{{ $item->vehicle?->vehicleType?->name ?? '-' }}</small>
                        </td>
                        <td class="d-none d-md-table-cell">{{ $item->vehicle?->vehicleType?->name ?? '-' }}</td>
                        <td class="d-none d-md-table-cell">{{ $item->vehicle?->branch?->name ?? '-' }}</td>
                        <td class="d-none d-md-table-cell text-end">{{ $item->billingItem?->formatted_amount ?? '-' }}</td>
                        <td>
                            @if($canManage)
                                <select class="form-select form-select-sm remark-select" name="remark">
                                    <option value="">-- Pilih Keterangan --</option>
                                    @foreach($remarks as $remark)
                                        <option value="{{ $remark->value }}" @selected($item->remark === $remark)>{{ $remark->label() }}</option>
                                    @endforeach
                                </select>
                            @elseif($item->remark)
                                <span class="badge bg-{{ $item->remark->badge() }}">{{ $item->remark->label() }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif

                            @if($canManage)
                                <input type="text" class="form-control form-control-sm notes-input mt-1" name="notes" value="{{ $item->notes }}" maxlength="500" placeholder="Catatan (opsional)">
                            @elseif($item->notes)
                                <small class="d-block text-muted mt-1">{{ $item->notes }}</small>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">Tidak ada kendaraan pada tagihan ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>

{{-- 5. Selesai --}}
<x-card>
    <x-slot name="header">
        <h3 class="card-title fw-semibold d-flex align-items-center">
            <span class="step-number {{ $visit->isOngoing() ? '' : 'done' }}">5</span> Penyelesaian
        </h3>
    </x-slot>

    @if($visit->isOngoing())
        @if($missing)
            <div class="alert alert-warning py-2 mb-3">
                <strong>Belum dapat diselesaikan:</strong>
                <ul class="mb-0 mt-1">
                    @foreach($missing as $item)<li>{{ $item }}</li>@endforeach
                </ul>
            </div>
        @endif

        @if($canManage)
            <form action="{{ route('transaction.visits.complete', $visit) }}" method="POST" id="completeForm">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Catatan Hasil Kunjungan</label>
                    <textarea name="completion_notes" class="form-control" rows="3" maxlength="3000" placeholder="Contoh: Diterima oleh Bpk. Andi (bagian keuangan), perusahaan menyanggupi pelunasan minggu depan.">{{ old('completion_notes') }}</textarea>
                </div>
                <button type="button" class="btn btn-success" id="completeBtn" @disabled($missing)>
                    <i class="fas fa-check-circle me-1"></i> Selesai
                </button>
            </form>
        @endif
    @else
        <p class="mb-1"><strong>Catatan hasil kunjungan:</strong></p>
        <p class="mb-0">{{ $visit->completion_notes ?: '-' }}</p>
    @endif
</x-card>

@if($canPay)
    @include('transaction.payments._modal', ['billing' => $visit->billing, 'visit' => $visit])
@endif
@endsection

@push('scripts')
<script>
    $(function () {
        // Pencarian nopol
        $('#vehicleSearch').on('input', function () {
            let keyword = this.value.trim().toUpperCase();
            $('#vehicleTable tbody tr.vehicle-row').each(function () {
                $(this).toggle($(this).data('plate').indexOf(keyword) !== -1);
            });
        });

        @if($canManage)
        function updateRemarkCounter(remarked) {
            const total = {{ $visit->vehicles->count() }};
            $('#remarkCounter').text(remarked + '/' + total + ' berketerangan')
                .siblings('.step-number').toggleClass('done', remarked === total);
        }

        // Simpan keterangan kendaraan otomatis
        function saveVehicle($row) {
            $row.addClass('saving');
            $.ajax({
                url: $row.data('url'),
                method: 'PATCH',
                data: {
                    remark: $row.find('.remark-select').val(),
                    notes: $row.find('.notes-input').val(),
                },
            }).done(function (res) {
                updateRemarkCounter(res.remarked);
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message, showConfirmButton: false, timer: 1500 });
            }).fail(function (xhr) {
                Swal.fire('Gagal', xhr.responseJSON?.message || 'Keterangan gagal disimpan.', 'error');
            }).always(function () {
                $row.removeClass('saving');
            });
        }
        $('.remark-select').on('change', function () { saveVehicle($(this).closest('tr')); });
        $('.notes-input').on('change', function () { saveVehicle($(this).closest('tr')); });

        $('#bulkApplyBtn').on('click', function () {
            const remark = $('#bulkRemarkSelect').val();
            const label = $('#bulkRemarkSelect option:selected').text();
            const notes = $('#bulkNotes').val().trim();
            const onlyEmpty = $('#bulkOnlyEmpty').is(':checked');
            const $rows = $('#vehicleTable tr.vehicle-row').filter(function () {
                return !onlyEmpty || !$(this).find('.remark-select').val();
            });
            if (!$rows.length) {
                Swal.fire('Tidak ada yang diisi', 'Semua kendaraan sudah berketerangan. Hilangkan centang "Hanya yang belum diisi" untuk menimpa.', 'info');
                return;
            }
            Swal.fire({
                title: 'Isi ' + $rows.length + ' kendaraan?',
                text: 'Keterangan diisi "' + label + '"' + (notes ? ' dengan catatan "' + notes + '"' : '') + (onlyEmpty ? '.' : ', termasuk yang sudah diisi sebelumnya.'),
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, terapkan',
                cancelButtonText: 'Batal',
            }).then(function (result) {
                if (!result.isConfirmed) return;
                const $btn = $('#bulkApplyBtn').prop('disabled', true);
                $.ajax({
                    url: @json(route('transaction.visits.vehicles.bulk', $visit)),
                    method: 'PATCH',
                    data: { remark: remark, notes: notes, only_empty: onlyEmpty ? 1 : 0 },
                }).done(function (res) {
                    $rows.find('.remark-select').val(remark);
                    if (notes) $rows.find('.notes-input').val(notes);
                    updateRemarkCounter(res.remarked);
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message, showConfirmButton: false, timer: 2000 });
                }).fail(function (xhr) {
                    Swal.fire('Gagal', xhr.responseJSON?.message || 'Keterangan gagal disimpan.', 'error');
                }).always(function () {
                    $btn.prop('disabled', false);
                });
            });
        });

        // Lokasi perangkat untuk foto tanpa GPS di metadata
        function detectLocation() {
            let $status = $('#locationStatus');
            if (!navigator.geolocation) {
                $status.html('<i class="fas fa-exclamation-triangle text-warning me-1"></i> Browser tidak mendukung lokasi. Gunakan foto yang memiliki GPS di metadata.');
                return;
            }
            navigator.geolocation.getCurrentPosition(function (pos) {
                $('#latitude').val(pos.coords.latitude);
                $('#longitude').val(pos.coords.longitude);
                $('#accuracy').val(pos.coords.accuracy);
                $status.html('<i class="fas fa-map-marker-alt text-success me-1"></i> Lokasi perangkat: '
                    + pos.coords.latitude.toFixed(6) + ', ' + pos.coords.longitude.toFixed(6)
                    + ' (±' + Math.round(pos.coords.accuracy) + ' m)');
            }, function (err) {
                $status.html('<i class="fas fa-exclamation-triangle text-warning me-1"></i> Lokasi perangkat tidak tersedia ('
                    + err.message + '). Izinkan akses lokasi, atau gunakan foto yang memiliki GPS di metadata.');
            }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 });
        }
        detectLocation();
        $('#photoInput').on('change', detectLocation);

        // ===== Kamera di aplikasi =====
        const camera = {
            view: document.getElementById('cameraView'),
            stage: document.getElementById('cameraStage'),
            video: document.getElementById('cameraVideo'),
            shot: document.getElementById('cameraShot'),
            stamp: document.getElementById('cameraStamp'),
            message: document.getElementById('cameraMessage'),
            stream: null,
            watchId: null,
            clockId: null,
            position: null,
            capturedAt: null,
            capturedPosition: null,
        };

        // Format sama dengan cap di server: "Kamis, 29 Oktober 2026 20:15:42 WIB"
        const stampDate = new Intl.DateTimeFormat('id-ID', {
            timeZone: @json($tz), weekday: 'long', day: '2-digit', month: 'long', year: 'numeric',
        });
        const stampTime = new Intl.DateTimeFormat('en-GB', {
            timeZone: @json($tz), hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false,
        });
        function formatStampTime(date) {
            const parts = Object.fromEntries(stampDate.formatToParts(date).map(p => [p.type, p.value]));
            return `${parts.weekday}, ${parts.day} ${parts.month} ${parts.year} ${stampTime.format(date)} {{ $tzLabel }}`;
        }
        function formatCoords(pos) {
            if (!pos) return 'Koordinat: mencari lokasi GPS…';
            return `Koordinat: ${pos.latitude.toFixed(6)}, ${pos.longitude.toFixed(6)} (±${Math.round(pos.accuracy)} m)`;
        }

        // Letakkan cap di bagian bawah area gambar yang tampil, dengan ukuran huruf sebanding foto akhir
        function layoutStamp() {
            const media = camera.shot.classList.contains('d-none') ? camera.video : camera.shot;
            const srcW = media.videoWidth || media.width, srcH = media.videoHeight || media.height;
            if (!srcW || !srcH) return;
            const box = camera.stage.getBoundingClientRect();
            const scale = Math.min(box.width / srcW, box.height / srcH);
            const w = srcW * scale, h = srcH * scale;
            const left = (box.width - w) / 2, top = (box.height - h) / 2;
            // Server: ukuran huruf = max(11pt, lebar/70) dengan lebar foto maks. 1600 px; 1pt ≈ 1,333 px
            const finalW = Math.min(Math.max(srcW, srcH), {{ (int) config('iwkbu.visit.photo_max_dimension', 1600) }}) * (srcW >= srcH ? 1 : srcW / srcH);
            const fontPx = Math.max(11, finalW / 70) * 1.333 * (w / finalW);
            Object.assign(camera.stamp.style, {
                left: left + 'px', width: w + 'px', bottom: (box.height - top - h) + 'px',
                fontSize: fontPx + 'px', padding: (fontPx * 0.9 / 1.333) + 'px',
            });
        }

        function setMessage(text) { camera.message.textContent = text || ''; }

        function updateLiveStamp() {
            document.getElementById('stampTime').textContent = formatStampTime(new Date());
            document.getElementById('stampCoords').textContent = formatCoords(camera.position);
            document.getElementById('shutterBtn').disabled = !camera.position || !camera.stream;
            if (camera.stream && !camera.position) setMessage('Menunggu lokasi GPS… pastikan izin lokasi aktif.');
        }

        function showLive() {
            camera.shot.classList.add('d-none');
            camera.video.classList.remove('d-none');
            $('#reviewControls').addClass('d-none');
            $('#liveControls').addClass('d-flex').show();
            clearInterval(camera.clockId);
            camera.clockId = setInterval(updateLiveStamp, 1000);
            updateLiveStamp();
            layoutStamp();
        }

        async function openCamera() {
            if (!navigator.mediaDevices?.getUserMedia) {
                Swal.fire('Kamera tidak tersedia', 'Browser ini tidak mendukung kamera di aplikasi. Buka lewat HTTPS, atau gunakan "unggah dari galeri".', 'warning');
                return;
            }
            camera.view.classList.remove('d-none');
            document.body.style.overflow = 'hidden';
            setMessage('Membuka kamera…');
            showLive();

            camera.watchId = navigator.geolocation?.watchPosition(function (pos) {
                camera.position = pos.coords;
                setMessage('');
                updateLiveStamp();
            }, function (err) {
                setMessage('Lokasi tidak tersedia (' + err.message + '). Izinkan akses lokasi untuk mengambil foto.');
            }, { enableHighAccuracy: true, maximumAge: 10000, timeout: 30000 });

            try {
                camera.stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } },
                    audio: false,
                });
                camera.video.srcObject = camera.stream;
                await camera.video.play().catch(() => {});
                setMessage(camera.position ? '' : 'Menunggu lokasi GPS… pastikan izin lokasi aktif.');
                updateLiveStamp();
            } catch (err) {
                setMessage('Kamera tidak dapat dibuka (' + err.message + '). Izinkan akses kamera, atau gunakan "unggah dari galeri".');
            }
        }

        function closeCamera() {
            clearInterval(camera.clockId);
            if (camera.watchId != null) navigator.geolocation.clearWatch(camera.watchId);
            camera.stream?.getTracks().forEach(t => t.stop());
            Object.assign(camera, { stream: null, watchId: null, position: null });
            camera.video.srcObject = null;
            camera.view.classList.add('d-none');
            document.body.style.overflow = '';
        }

        function capture() {
            const v = camera.video;
            camera.shot.width = v.videoWidth;
            camera.shot.height = v.videoHeight;
            camera.shot.getContext('2d').drawImage(v, 0, 0);
            camera.capturedAt = new Date();
            camera.capturedPosition = camera.position;

            // Cap dibekukan pada waktu & lokasi saat jepret
            clearInterval(camera.clockId);
            document.getElementById('stampTime').textContent = formatStampTime(camera.capturedAt);
            document.getElementById('stampCoords').textContent = formatCoords(camera.capturedPosition);
            camera.video.classList.add('d-none');
            camera.shot.classList.remove('d-none');
            $('#liveControls').removeClass('d-flex').hide();
            $('#reviewControls').removeClass('d-none');
            setMessage('');
            layoutStamp();
        }

        function usePhoto() {
            const $btn = $('#usePhotoBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Mengunggah…');
            camera.shot.toBlob(function (blob) {
                const file = new File([blob], 'kamera-' + camera.capturedAt.getTime() + '.jpg', { type: 'image/jpeg' });
                const pos = camera.capturedPosition;
                $('#latitude').val(pos.latitude);
                $('#longitude').val(pos.longitude);
                $('#accuracy').val(pos.accuracy);
                $('#capturedAt').val(camera.capturedAt.toISOString());
                $('#photoCaption').val($('#cameraCaption').val());

                try {
                    const transfer = new DataTransfer();
                    transfer.items.add(file);
                    document.getElementById('photoInput').files = transfer.files;
                    closeCamera();
                    document.getElementById('photoForm').submit();
                } catch (e) {
                    // Browser lama tanpa DataTransfer: kirim lewat fetch
                    const data = new FormData(document.getElementById('photoForm'));
                    data.set('photo', file);
                    fetch(document.getElementById('photoForm').action, { method: 'POST', body: data, credentials: 'same-origin' })
                        .then(res => { window.location.href = res.url || window.location.href; })
                        .catch(() => {
                            $btn.prop('disabled', false).html('<i class="fas fa-check me-1"></i> Gunakan Foto');
                            Swal.fire('Gagal', 'Foto gagal diunggah. Periksa koneksi lalu coba lagi.', 'error');
                        });
                }
            }, 'image/jpeg', 0.9);
        }

        $('#openCameraBtn').on('click', openCamera);
        $('#closeCameraBtn').on('click', closeCamera);
        $('#shutterBtn').on('click', capture);
        $('#retakeBtn').on('click', function () { setMessage(''); showLive(); });
        $('#usePhotoBtn').on('click', usePhoto);
        camera.video.addEventListener('loadedmetadata', layoutStamp);
        window.addEventListener('resize', layoutStamp);

        $('#completeBtn').on('click', function () {
            let unremarked = {{ $visit->vehicles->count() }} - parseInt($('#remarkCounter').text(), 10);
            Swal.fire({
                title: 'Selesaikan kunjungan?',
                html: 'Data akan dipindahkan ke tab <strong>Data Selesai</strong> dan tidak dapat diubah lagi.'
                    + (unremarked > 0 ? '<br><br><span class="text-danger">' + unremarked + ' kendaraan belum diberi keterangan.</span>' : ''),
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#38a169',
                cancelButtonColor: '#718096',
                confirmButtonText: 'Ya, Selesai',
                cancelButtonText: 'Batal',
            }).then(function (result) {
                if (result.isConfirmed) {
                    $('#completeForm').submit();
                }
            });
        });
        @endif
    });
</script>
@endpush
