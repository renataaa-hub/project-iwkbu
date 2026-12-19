@extends('layouts.app')

@section('title', 'Kendaraan Belum Bayar — ' . $vehicleType->name)
@section('page-title', 'Rekap Pembayaran — Kendaraan')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('transaction.rekap-pembayaran.index') }}">Rekap Pembayaran</a></li>
    <li class="breadcrumb-item">
        <a href="{{ route('transaction.rekap-pembayaran.vehicles', $company->id) }}">{{ $company->name }}</a>
    </li>
    <li class="breadcrumb-item active">{{ $vehicleType->name }}</li>
@endsection

@push('styles')
<style>
    .vehicle-table th {
        font-size: 12px;
        font-weight: 600;
        color: var(--text-secondary);
        text-transform: uppercase;
        letter-spacing: 0.05em;
        white-space: nowrap;
    }
    .vehicle-row td {
        vertical-align: middle;
        font-size: 13px;
    }
    .plate-badge {
        font-family: 'Courier New', monospace;
        font-weight: 700;
        font-size: 13px;
        background: #1a2332;
        color: #fff;
        padding: 3px 10px;
        border-radius: 4px;
        letter-spacing: 1px;
    }
    .arrears-pill {
        display: inline-flex; align-items: center; gap: 4px;
        padding: 2px 8px;
        border-radius: 20px;
        font-size: 11px; font-weight: 600;
    }
    .arrears-pill.high { background: #fff5f5; color: var(--danger); border: 1px solid #fed7d7; }
    .arrears-pill.low  { background: #fffbeb; color: var(--warning); border: 1px solid #fef3c7; }
    .arrears-pill.none { background: #f0fff4; color: var(--success); border: 1px solid #c6f6d5; }

    /* Modal Styles */
    .modal-proof-preview {
        max-height: 200px;
        object-fit: contain;
        width: 100%;
        border-radius: 8px;
        border: 2px solid var(--border-color);
        display: none;
    }
    .upload-zone {
        border: 2px dashed var(--border-color);
        border-radius: 10px;
        padding: 24px;
        text-align: center;
        cursor: pointer;
        transition: border-color 0.2s, background 0.2s;
    }
    .upload-zone:hover, .upload-zone.drag-over {
        border-color: var(--primary);
        background: #f0f4ff;
    }
    .upload-zone i { font-size: 28px; color: var(--text-muted); margin-bottom: 8px; }
    .upload-zone small { display: block; color: var(--text-muted); font-size: 12px; margin-top: 4px; }

    /* History Modal */
    .history-item {
        padding: 10px 0;
        border-bottom: 1px solid var(--border-color);
    }
    .history-item:last-child { border-bottom: none; }
    .proof-thumb {
        width: 48px; height: 48px;
        object-fit: cover;
        border-radius: 6px;
        cursor: pointer;
        transition: transform 0.15s;
    }
    .proof-thumb:hover { transform: scale(1.1); }
</style>
@endpush

@section('content')

{{-- Navigation --}}
<div class="row mb-3">
    <div class="col-12">
        <a href="{{ route('transaction.rekap-pembayaran.vehicles', $company->id) }}" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i>Kembali ke Tipe Kendaraan
        </a>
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

{{-- Context Info --}}
<div class="card mb-4 shadow-sm" style="border-left: 4px solid var(--danger);">
    <div class="card-body p-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="d-flex align-items-center justify-content-center rounded bg-danger bg-opacity-10 text-danger"
                     style="width:56px; height:56px; font-size:22px; flex-shrink:0;">
                    <i class="fas fa-bus"></i>
                </div>
                <div>
                    <div class="fw-bold" style="color: var(--primary); font-size: 18px;">
                        {{ $company->name }}
                    </div>
                    <div class="text-muted mt-1" style="font-size: 14px;">
                        Tipe: <span class="fw-semibold text-dark">{{ $vehicleType->name }}</span>
                        &nbsp;·&nbsp;
                        <span class="text-danger fw-semibold">{{ $vehicles->count() }} unit belum bayar</span>
                    </div>
                </div>
            </div>
            <div class="text-muted" style="font-size: 12px;">
                <i class="fas fa-info-circle me-1"></i>
                Klik tombol <strong>Bayar</strong> untuk mencatat pembayaran per kendaraan
            </div>
        </div>
    </div>
</div>

{{-- Vehicle Table --}}
<div class="card shadow-sm border-0">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3 border-bottom">
        <span class="fw-bold" style="font-size: 15px; color: var(--text-primary);">
            <i class="fas fa-list text-muted me-2"></i>Daftar Kendaraan Belum Bayar
        </span>
        <span class="badge bg-danger px-3 py-2 rounded-pill">{{ $vehicles->count() }} unit</span>
    </div>
    <div class="card-body p-0">
        @if($vehicles->isEmpty())
        <div class="text-center py-5 text-muted">
            <i class="fas fa-check-circle fa-3x mb-3 text-success"></i>
            <h6>Semua kendaraan sudah lunas</h6>
            <p class="text-muted mb-0">Tidak ada tunggakan untuk tipe kendaraan ini.</p>
        </div>
        @else
        <div class="table-responsive">
            <table class="table vehicle-table mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">#</th>
                        <th>No. Polisi</th>
                        <th>Rute</th>
                        <th>Loket</th>
                        <th>Tunggakan</th>
                        <th>Tarif/bln</th>
                        <th>Bayar Terakhir</th>
                        <th class="text-center pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($vehicles as $i => $vehicle)
                    <tr class="vehicle-row" id="vehicle-row-{{ $vehicle->id }}">
                        <td class="ps-3 text-muted">{{ $i + 1 }}</td>
                        <td>
                            <span class="plate-badge">{{ $vehicle->plate_number }}</span>
                        </td>
                        <td>
                            <span class="text-dark">{{ $vehicle->route ?? '-' }}</span>
                        </td>
                        <td class="text-muted">{{ $vehicle->counter?->name ?? '-' }}</td>
                        <td>
                            @if(($vehicle->arrears_months ?? 0) > 6)
                                <span class="arrears-pill high">
                                    <i class="fas fa-exclamation-circle"></i>
                                    {{ $vehicle->arrears_months }} bulan
                                </span>
                            @elseif(($vehicle->arrears_months ?? 0) > 0)
                                <span class="arrears-pill low">
                                    <i class="fas fa-clock"></i>
                                    {{ $vehicle->arrears_months }} bulan
                                </span>
                            @else
                                <span class="arrears-pill none">
                                    <i class="fas fa-file-invoice"></i>
                                    Tagihan aktif
                                </span>
                            @endif
                        </td>
                        <td class="text-muted">
                            {{ $vehicle->tariff ? 'Rp ' . number_format($vehicle->tariff->amount, 0, ',', '.') : '-' }}
                        </td>
                        <td>
                            @php $lastPayment = $vehicle->vehiclePayments->first(); @endphp
                            @if($lastPayment)
                                <span class="text-success" style="font-size: 12px;">
                                    <i class="fas fa-check-circle me-1"></i>
                                    {{ $lastPayment->payment_date?->format('d/m/Y') }}
                                </span>
                            @else
                                <span class="text-muted" style="font-size: 12px;">Belum ada</span>
                            @endif
                        </td>
                        <td class="text-center pe-3">
                            <div class="d-flex gap-1 justify-content-center">
                                {{-- Tombol Riwayat --}}
                                <button type="button" class="btn btn-sm btn-outline-info btn-history"
                                    title="Riwayat Pembayaran"
                                    data-vehicle-id="{{ $vehicle->id }}"
                                    data-vehicle-plate="{{ $vehicle->plate_number }}">
                                    <i class="fas fa-history"></i>
                                </button>
                                {{-- Tombol Bayar --}}
                                @can('rekap-pembayaran.create')
                                <button type="button" class="btn btn-sm btn-danger btn-pay"
                                    title="Catat Pembayaran"
                                    data-vehicle-id="{{ $vehicle->id }}"
                                    data-vehicle-plate="{{ $vehicle->plate_number }}"
                                    data-vehicle-route="{{ $vehicle->route ?? '-' }}"
                                    data-arrears="{{ $vehicle->arrears_months ?? 0 }}"
                                    data-tariff="{{ $vehicle->tariff ? number_format($vehicle->tariff->amount, 0, ',', '.') : '-' }}">
                                    <i class="fas fa-money-bill-wave me-1"></i>Bayar
                                </button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>

{{-- ============================================================ --}}
{{-- MODAL: CATAT PEMBAYARAN --}}
{{-- ============================================================ --}}
<div class="modal fade" id="payModal" tabindex="-1" aria-labelledby="payModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header" style="background: var(--primary); color: #fff;">
                <h6 class="modal-title" id="payModalLabel">
                    <i class="fas fa-money-bill-wave me-2"></i>
                    Catat Pembayaran — <span id="modalPlate" class="fw-bold"></span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <form id="payForm" method="POST"
                  action="{{ route('transaction.rekap-pembayaran.store') }}"
                  enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="vehicle_id" id="payVehicleId">

                <div class="modal-body">
                    {{-- Info Kendaraan --}}
                    <div class="alert alert-light border mb-3 py-2" style="font-size: 12px;">
                        <div class="d-flex gap-3">
                            <div>
                                <span class="text-muted">No. Polisi:</span>
                                <strong id="infoPlate">-</strong>
                            </div>
                            <div>
                                <span class="text-muted">Rute:</span>
                                <span id="infoRoute">-</span>
                            </div>
                            <div>
                                <span class="text-muted">Tunggakan:</span>
                                <span id="infoArrears" class="text-danger fw-semibold">-</span>
                            </div>
                        </div>
                    </div>

                    {{-- Tanggal Pembayaran --}}
                    <div class="mb-3">
                        <label for="paymentDate" class="form-label fw-semibold" style="font-size: 13px;">
                            Tanggal Pembayaran <span class="text-danger">*</span>
                        </label>
                        <input type="date" class="form-control" id="paymentDate" name="payment_date"
                               max="{{ date('Y-m-d') }}" required>
                        <div class="invalid-feedback">Tanggal pembayaran wajib diisi.</div>
                    </div>

                    {{-- Upload Bukti Foto --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size: 13px;">
                            Bukti Pembayaran (Foto) <span class="text-danger">*</span>
                        </label>
                        <div class="upload-zone" id="uploadZone" onclick="document.getElementById('proofFile').click()">
                            <i class="fas fa-cloud-upload-alt d-block"></i>
                            <div id="uploadText" style="font-size: 13px; color: var(--text-secondary);">
                                Klik atau drag & drop foto bukti pembayaran
                            </div>
                            <small>Format: JPG, JPEG, PNG · Maks. 5MB</small>
                        </div>
                        <input type="file" id="proofFile" name="proof_file"
                               accept=".jpg,.jpeg,.png" class="d-none" required>
                        <div class="mt-2">
                            <img id="proofPreview" class="modal-proof-preview" src="#" alt="Preview">
                        </div>
                        <div class="invalid-feedback d-block" id="proofFileError" style="display: none !important;"></div>
                    </div>

                    {{-- Nominal (Opsional) --}}
                    <div class="mb-3">
                        <label for="payAmount" class="form-label fw-semibold" style="font-size: 13px;">
                            Nominal Pembayaran
                            <span class="text-muted fw-normal">(opsional)</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="text" class="form-control" id="payAmount" name="amount"
                                   placeholder="Contoh: 500.000" autocomplete="off">
                        </div>
                        <div class="form-text">Kosongkan jika tidak ingin mengisi nominal.</div>
                    </div>

                    {{-- Catatan (Opsional) --}}
                    <div class="mb-1">
                        <label for="payNotes" class="form-label fw-semibold" style="font-size: 13px;">
                            Catatan <span class="text-muted fw-normal">(opsional)</span>
                        </label>
                        <textarea class="form-control" id="payNotes" name="notes"
                                  rows="2" placeholder="Keterangan tambahan..." maxlength="500"></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Batal
                    </button>
                    <button type="submit" class="btn btn-danger" id="submitPayBtn">
                        <i class="fas fa-save me-1"></i>Simpan Pembayaran
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ============================================================ --}}
{{-- MODAL: RIWAYAT PEMBAYARAN --}}
{{-- ============================================================ --}}
<div class="modal fade" id="historyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header" style="background: var(--info); color: #fff;">
                <h6 class="modal-title">
                    <i class="fas fa-history me-2"></i>Riwayat Pembayaran —
                    <span id="historyPlate" class="fw-bold"></span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="historyBody">
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-spinner fa-spin fa-2x mb-2"></i>
                    <div>Memuat riwayat...</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Preview Bukti Besar --}}
<div class="modal fade" id="previewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-dark">
            <div class="modal-header border-0">
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-2">
                <img id="previewBigImg" src="#" class="img-fluid" style="max-height: 80vh; border-radius: 8px;">
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    const payModal = new bootstrap.Modal(document.getElementById('payModal'));
    const historyModal = new bootstrap.Modal(document.getElementById('historyModal'));
    const previewModal = new bootstrap.Modal(document.getElementById('previewModal'));

    // ===== TOMBOL BAYAR =====
    document.querySelectorAll('.btn-pay').forEach(btn => {
        btn.addEventListener('click', function () {
            const vehicleId = this.dataset.vehicleId;
            const plate     = this.dataset.vehiclePlate;
            const route     = this.dataset.vehicleRoute;
            const arrears   = this.dataset.arrears;
            const tariff    = this.dataset.tariff;

            document.getElementById('payVehicleId').value = vehicleId;
            document.getElementById('modalPlate').textContent = plate;
            document.getElementById('infoPlate').textContent  = plate;
            document.getElementById('infoRoute').textContent  = route;
            document.getElementById('infoArrears').textContent = arrears > 0
                ? arrears + ' bulan (Rp ' + tariff + '/bln)'
                : 'Dari tagihan aktif';

            // Reset form
            document.getElementById('payForm').reset();
            document.getElementById('proofPreview').style.display = 'none';
            document.getElementById('uploadText').innerHTML = 'Klik atau drag & drop foto bukti pembayaran';
            document.getElementById('proofFileError').textContent = '';

            // Set default tanggal = hari ini
            document.getElementById('paymentDate').value = '{{ date("Y-m-d") }}';

            payModal.show();
        });
    });

    // ===== UPLOAD FILE PREVIEW =====
    const proofFile  = document.getElementById('proofFile');
    const preview    = document.getElementById('proofPreview');
    const uploadText = document.getElementById('uploadText');
    const uploadZone = document.getElementById('uploadZone');

    proofFile.addEventListener('change', function () {
        handleFileSelect(this.files[0]);
    });

    // Drag & Drop
    uploadZone.addEventListener('dragover', e => {
        e.preventDefault();
        uploadZone.classList.add('drag-over');
    });
    uploadZone.addEventListener('dragleave', () => uploadZone.classList.remove('drag-over'));
    uploadZone.addEventListener('drop', e => {
        e.preventDefault();
        uploadZone.classList.remove('drag-over');
        const file = e.dataTransfer.files[0];
        if (file) {
            proofFile.files = e.dataTransfer.files;
            handleFileSelect(file);
        }
    });

    function handleFileSelect(file) {
        if (!file) return;

        const allowed = ['image/jpeg', 'image/jpg', 'image/png'];
        const errEl = document.getElementById('proofFileError');

        if (!allowed.includes(file.type)) {
            errEl.textContent = 'File harus berformat JPG, JPEG, atau PNG.';
            errEl.style.display = 'block';
            preview.style.display = 'none';
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            errEl.textContent = 'Ukuran file maksimal 5MB.';
            errEl.style.display = 'block';
            preview.style.display = 'none';
            return;
        }

        errEl.style.display = 'none';
        const reader = new FileReader();
        reader.onload = e => {
            preview.src = e.target.result;
            preview.style.display = 'block';
            uploadText.innerHTML = '<i class="fas fa-check-circle text-success me-1"></i><strong>' + file.name + '</strong>';
        };
        reader.readAsDataURL(file);
    }

    // ===== FORMAT NOMINAL INPUT =====
    document.getElementById('payAmount').addEventListener('input', function () {
        let val = this.value.replace(/\D/g, '');
        if (val) {
            this.value = parseInt(val).toLocaleString('id-ID');
        }
    });

    // ===== FORM SUBMIT VALIDATION =====
    document.getElementById('payForm').addEventListener('submit', function (e) {
        let valid = true;
        const date  = document.getElementById('paymentDate').value;
        const file  = proofFile.files[0];
        const errEl = document.getElementById('proofFileError');

        if (!date) {
            document.getElementById('paymentDate').classList.add('is-invalid');
            valid = false;
        } else {
            document.getElementById('paymentDate').classList.remove('is-invalid');
        }

        if (!file) {
            errEl.textContent = 'Bukti foto pembayaran wajib diupload.';
            errEl.style.display = 'block';
            valid = false;
        }

        if (!valid) {
            e.preventDefault();
            return;
        }

        // Show loading state
        const submitBtn = document.getElementById('submitPayBtn');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Menyimpan...';
    });

    // ===== TOMBOL RIWAYAT =====
    document.querySelectorAll('.btn-history').forEach(btn => {
        btn.addEventListener('click', function () {
            const vehicleId = this.dataset.vehicleId;
            const plate     = this.dataset.vehiclePlate;

            document.getElementById('historyPlate').textContent = plate;
            document.getElementById('historyBody').innerHTML = `
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-spinner fa-spin fa-2x mb-2"></i>
                    <div>Memuat riwayat...</div>
                </div>`;

            historyModal.show();

            fetch('{{ route("transaction.rekap-pembayaran.history", ":id") }}'.replace(':id', vehicleId), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => {
                if (data.payments.length === 0) {
                    document.getElementById('historyBody').innerHTML = `
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-inbox fa-2x mb-2"></i>
                            <div>Belum ada riwayat pembayaran</div>
                        </div>`;
                    return;
                }

                let html = '';
                data.payments.forEach(p => {
                    html += `
                    <div class="history-item d-flex gap-3 align-items-start">
                        <img src="${p.proof_url}" class="proof-thumb" alt="Bukti"
                             onclick="showPreview('${p.proof_url}')">
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-semibold" style="font-size: 13px;">
                                    <i class="fas fa-calendar me-1 text-muted"></i>${p.payment_date}
                                </span>
                                <span class="badge bg-success">${p.amount}</span>
                            </div>
                            <div class="text-muted" style="font-size: 12px; margin-top: 3px;">
                                <i class="fas fa-user me-1"></i>${p.created_by}
                                &nbsp;·&nbsp;
                                <i class="fas fa-clock me-1"></i>${p.created_at}
                            </div>
                            ${p.notes ? `<div class="text-muted mt-1" style="font-size: 12px;"><i class="fas fa-comment me-1"></i>${p.notes}</div>` : ''}
                        </div>
                    </div>`;
                });

                document.getElementById('historyBody').innerHTML = html;
            })
            .catch(() => {
                document.getElementById('historyBody').innerHTML = `
                    <div class="text-center py-4 text-danger">
                        <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                        <div>Gagal memuat riwayat. Coba lagi.</div>
                    </div>`;
            });
        });
    });

    // ===== PREVIEW BUKTI BESAR =====
    window.showPreview = function(url) {
        document.getElementById('previewBigImg').src = url;
        previewModal.show();
    };
});
</script>
@endpush
