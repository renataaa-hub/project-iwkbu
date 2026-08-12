@extends('layouts.app')

@section('title', 'Rincian Tagihan IWKBU')
@section('page-title', 'Rincian Tagihan IWKBU')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('transaction.billings.index') }}">Tagihan</a></li>
    <li class="breadcrumb-item active">Detail Tagihan</li>
@endsection

@push('styles')
<style>
    @media print {
        body * {
            visibility: hidden;
        }
        #printArea, #printArea * {
            visibility: visible;
        }
        #printArea {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
        }
        .no-print {
            display: none !important;
        }
        .card {
            border: none !important;
            box-shadow: none !important;
        }
    }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-12">
        <div class="mb-3 d-flex justify-content-between align-items-center no-print">
            <a href="{{ route('transaction.billings.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
            <div>
                <button type="button" class="btn btn-warning me-2" id="editModeBtn">
                    <i class="fas fa-edit me-1"></i> Mode Edit (Word)
                </button>
                <button onclick="window.print()" class="btn btn-primary me-2">
                    <i class="fas fa-print me-1"></i> Cetak Tagihan
                </button>
                @can('payments.create')
                    @if($billing->status->value === 'unpaid' || $billing->status->value === 'partial')
                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#paymentModal">
                        <i class="fas fa-money-bill-wave me-1"></i> Bayar Tagihan
                    </button>
                    @endif
                @endcan
            </div>
        </div>

        <x-card id="printArea">
            <!-- Kop Surat -->
            <div class="row mb-4 align-items-center" style="border-bottom: 3px solid #000; padding-bottom: 15px;">
                <div class="col-2 text-center">
                    <img src="{{ asset('images/logo-jr.png') }}" alt="Logo Jasa Raharja" style="max-height: 90px; width: auto;">
                </div>
                <div class="col-8 text-center">
                    <h4 class="fw-bold mb-1" style="color: #1e3a5f;">PT JASA RAHARJA</h4>
                    <h6 class="fw-bold mb-1">KANTOR WILAYAH JAWA TIMUR</h6>
                    <p class="mb-0 text-muted" style="font-size: 0.85rem;">
                        Jl. Diponegoro No. 98 - 100, Surabaya, Jawa Timur 60241<br>
                        Telp: (031) 5674063 | Email: jatim@jasaraharja.co.id
                    </p>
                </div>
                <div class="col-2"></div>
            </div>

            <!-- Judul Surat -->
            <div class="row mb-4">
                <div class="col-12 text-center">
                    <h5 class="fw-bold text-decoration-underline mb-1">SURAT PENAGIHAN IWKBU</h5>
                    <p class="fw-bold mb-0">Nomor: {{ $billing->billing_number }}</p>
                </div>
            </div>

            <!-- Pengantar Surat -->
            <div class="row mb-4">
                <div class="col-12">
                    <p class="mb-1">Kepada Yth,</p>
                    <h5 class="fw-bold mb-1">{{ $billing->company?->name ?? 'Perusahaan Tidak Ditemukan' }}</h5>
                    <p class="mb-1">{{ $billing->company?->address ?? '-' }}</p>
                    <p class="mb-4">NPWP: {{ $billing->company?->npwp ?? '-' }}</p>
                    
                    <p class="mb-2 text-justify">
                        Dengan hormat,<br>
                        Berdasarkan catatan sistem kami, bersama ini kami sampaikan bahwa perusahaan Saudara memiliki kewajiban pembayaran <strong>Iuran Wajib Kendaraan Bermotor Umum (IWKBU)</strong> untuk periode <strong>{{ $billing->period_label }}</strong>.
                    </p>
                    <p class="mb-3 text-justify">
                        Adapun rincian kendaraan dan besaran tagihan yang harus diselesaikan adalah sebagai berikut:
                    </p>
                </div>
            </div>

            <!-- Tabel Kendaraan -->
            <div class="row">
                <div class="col-12">
                    <table class="table table-bordered table-striped">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width: 5%">No</th>
                                <th>No. Polisi</th>
                                <th>Jenis Kendaraan</th>
                                <th>Tarif / Bln</th>
                                <th class="text-center">Bln Nunggak</th>
                                <th class="text-end" style="width: 20%">Total (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($billing->items as $index => $item)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td>{{ $item->plate_number }}</td>
                                <td>{{ $item->vehicle->vehicleType->name ?? '-' }}<br><small class="text-muted">{{ $item->route }}</small></td>
                                <td>Rp {{ number_format($item->vehicle->tariff->amount ?? 0, 0, ',', '.') }}</td>
                                <td class="text-center">{{ $item->vehicle->arrears_months > 0 ? $item->vehicle->arrears_months : 1 }} Bulan</td>
                                <td class="text-end">{{ $item->formatted_amount }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="4" class="text-end text-uppercase">Total Tagihan</th>
                                <th class="text-end fs-5">{{ $billing->formatted_total }}</th>
                            </tr>
                            <tr>
                                <th colspan="4" class="text-end text-uppercase">Sudah Dibayar</th>
                                <th class="text-end text-success fs-5">Rp {{ number_format($billing->paid_amount, 0, ',', '.') }}</th>
                            </tr>
                            <tr>
                                <th colspan="4" class="text-end text-uppercase">Sisa Tagihan</th>
                                <th class="text-end text-danger fs-5">{{ $billing->formatted_outstanding }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            @if($billing->notes)
            <div class="row mt-3">
                <div class="col-12">
                    <p class="text-muted mb-1"><strong>Catatan:</strong></p>
                    <p>{{ $billing->notes }}</p>
                </div>
            </div>
            @endif

            <!-- Penutup Surat -->
            <div class="row mt-4">
                <div class="col-12 text-justify mb-4">
                    <p>
                        Status Tagihan Saat Ini: 
                        @if($billing->status->value === 'paid')
                            <strong class="text-success">LUNAS</strong>
                        @elseif($billing->status->value === 'partial')
                            <strong class="text-warning">BAYAR SEBAGIAN</strong>
                        @elseif($billing->status->value === 'cancelled')
                            <strong class="text-danger">DIBATALKAN</strong>
                        @else
                            <strong class="text-danger">BELUM DIBAYAR</strong>
                        @endif
                    </p>
                    <p class="mb-2">
                        Pembayaran dapat dilakukan melalui loket resmi kami atau melalui transfer antar bank. <strong>Mohon abaikan surat tagihan ini apabila Saudara telah melakukan pelunasan.</strong>
                    </p>
                    <p>Demikian pemberitahuan ini kami sampaikan. Atas perhatian dan kerja sama yang baik, kami ucapkan terima kasih.</p>
                </div>
                
                <div class="col-7"></div>
                <div class="col-5 text-center mt-2">
                    <p class="mb-1">Surabaya, {{ $billing->generated_at->format('d F Y') }}</p>
                    <p class="fw-bold mb-5 pb-4">PT Jasa Raharja</p>
                    <p class="fw-bold text-decoration-underline mb-0">{{ $billing->generatedBy->name ?? 'Petugas Berwenang' }}</p>
                    <p class="mb-0">Petugas Jasa Raharja</p>
                </div>
            </div>
        </x-card>

        @if($billing->payments->count() > 0)
        <!-- Riwayat Pembayaran -->
        <h4 class="mt-4 mb-3 no-print">Riwayat Pembayaran</h4>
        <x-card class="no-print">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>No. Pembayaran</th>
                            <th>Tanggal</th>
                            <th>Metode</th>
                            <th>Nominal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($billing->payments as $payment)
                        <tr>
                            <td>{{ $payment->payment_number }}</td>
                            <td>{{ $payment->payment_date->format('d/m/Y') }}</td>
                            <td>{{ $payment->payment_method }}</td>
                            <td class="text-end">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                            <td>{{ $payment->status->value }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
        @endif
    </div>
</div>

{{-- Payment Modal --}}
@can('payments.create')
@if($billing->status->value === 'unpaid' || $billing->status->value === 'partial')
<x-modal id="paymentModal" title="Bayar Tagihan IWKBU">
    <form action="{{ route('transaction.payments.store') }}" method="POST" enctype="multipart/form-data" id="paymentForm">
        @csrf
        <input type="hidden" name="billing_id" value="{{ $billing->id }}">
        
        <div class="mb-3">
            <label class="form-label">Sisa Tagihan</label>
            <input type="text" class="form-control" value="{{ $billing->formatted_outstanding }}" readonly disabled>
            <small class="text-muted d-block mt-1">Anda dapat membayar lunas atau sebagian dari nominal sisa tagihan.</small>
        </div>

        <div class="mb-3">
            <label for="amount" class="form-label">Nominal Pembayaran (Rp) <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="amount" name="amount" value="{{ old('amount', (int)$billing->outstanding_amount) }}" required>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="payment_date" class="form-label">Tanggal Bayar <span class="text-danger">*</span></label>
                <input type="date" class="form-control" id="payment_date" name="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}" required max="{{ date('Y-m-d') }}">
            </div>
            <div class="col-md-6 mb-3">
                <label for="payment_method" class="form-label">Metode Pembayaran <span class="text-danger">*</span></label>
                <select class="form-select" id="payment_method" name="payment_method" required>
                    <option value="cash" {{ old('payment_method') == 'cash' ? 'selected' : '' }}>Tunai / Cash</option>
                    <option value="transfer" {{ old('payment_method') == 'transfer' ? 'selected' : '' }}>Transfer Bank</option>
                    <option value="edc" {{ old('payment_method') == 'edc' ? 'selected' : '' }}>EDC</option>
                    <option value="other" {{ old('payment_method') == 'other' ? 'selected' : '' }}>Lainnya</option>
                </select>
            </div>
        </div>

        <!-- Opsi Transfer (ditampilkan via JS jika metode transfer) -->
        <div id="transferDetails" class="d-none border p-3 mb-3 bg-light rounded">
            <h6 class="fw-bold mb-3">Detail Transfer (Opsional)</h6>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="bank_name" class="form-label">Nama Bank Asal</label>
                    <input type="text" class="form-control" id="bank_name" name="bank_name" value="{{ old('bank_name') }}" placeholder="Contoh: BCA">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="account_number" class="form-label">Nomor Rekening</label>
                    <input type="text" class="form-control" id="account_number" name="account_number" value="{{ old('account_number') }}">
                </div>
                <div class="col-md-12 mb-3">
                    <label for="account_name" class="form-label">Nama Pemilik Rekening</label>
                    <input type="text" class="form-control" id="account_name" name="account_name" value="{{ old('account_name') }}">
                </div>
            </div>
        </div>

        <div class="mb-3">
            <label for="reference_number" class="form-label">No. Referensi / Bukti (Opsional)</label>
            <input type="text" class="form-control" id="reference_number" name="reference_number" value="{{ old('reference_number') }}">
        </div>

        <div class="mb-3">
            <label for="proof_file" class="form-label">Upload Bukti Bayar (Opsional)</label>
            <input type="file" class="form-control" id="proof_file" name="proof_file" accept=".jpg,.jpeg,.png,.pdf">
            <small class="text-muted d-block mt-1">Format: JPG/PNG/PDF. Max 5MB.</small>
        </div>

        <div class="mb-3">
            <label for="notes" class="form-label">Catatan Tambahan (Opsional)</label>
            <textarea class="form-control" id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
        </div>

        <x-slot name="footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-success">Proses Pembayaran</button>
        </x-slot>
    </form>
</x-modal>
@endif
@endcan


@push('scripts')
<script>
    $(document).ready(function() {
        $('#editModeBtn').on('click', function() {
            let printArea = document.getElementById('printArea');
            let $btn = $(this);
            
            if (printArea.getAttribute('contenteditable') === "true") {
                printArea.setAttribute('contenteditable', "false");
                printArea.style.border = "";
                printArea.style.backgroundColor = "";
                $btn.html('<i class="fas fa-edit me-1"></i> Mode Edit (Word)');
                $btn.removeClass('btn-secondary').addClass('btn-warning');
            } else {
                printArea.setAttribute('contenteditable', "true");
                printArea.style.border = "2px dashed #ffc107";
                printArea.style.backgroundColor = "#fffdf5";
                printArea.focus();
                $btn.html('<i class="fas fa-check me-1"></i> Selesai Edit');
                $btn.removeClass('btn-warning').addClass('btn-secondary');
            }
        });

        // Format Rupiah function
        function formatRupiah(angka, prefix) {
            var number_string = angka.replace(/[^,\d]/g, '').toString(),
            split   		= number_string.split(','),
            sisa     		= split[0].length % 3,
            rupiah     		= split[0].substr(0, sisa),
            ribuan     		= split[0].substr(sisa).match(/\d{3}/gi);
            if(ribuan){
                separator = sisa ? '.' : '';
                rupiah += separator + ribuan.join('.');
            }
            rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
            return prefix == undefined ? rupiah : (rupiah ? 'Rp ' + rupiah : '');
        }

        // Apply format on load
        let amtInput = $('#amount');
        if(amtInput.val()) {
            amtInput.val(formatRupiah(amtInput.val()));
        }

        // Apply format on keyup
        $('#amount').on('keyup', function() {
            this.value = formatRupiah(this.value);
        });

        // Toggle transfer details
        function toggleTransferDetails() {
            if ($('#payment_method').val() === 'transfer') {
                $('#transferDetails').removeClass('d-none');
            } else {
                $('#transferDetails').addClass('d-none');
            }
        }

        $('#payment_method').on('change', toggleTransferDetails);
        toggleTransferDetails(); // run on load
    });
</script>
@endpush

@endsection
