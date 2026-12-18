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
@php
    $isOpen = in_array($billing->status, [\App\Enums\BillingStatus::UNPAID, \App\Enums\BillingStatus::PARTIAL], true);
    $visit = $billing->collectionVisit;
    $movesToOngoing = !$visit && $isOpen && auth()->user()->can('visits.manage');
    // Cetak & edit surat tagihan hanya untuk yang menerbitkan tagihan; finance cukup melihat dan memverifikasi pembayaran
    $canIssue = auth()->user()->can('invoices.generate');
@endphp
<div class="row">
    <div class="col-12">
        <div class="mb-3 d-flex flex-wrap justify-content-between align-items-start gap-2 no-print">
            <a href="{{ route('transaction.billings.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
            <div class="d-flex flex-wrap gap-2 billing-actions">
                @if($canIssue)
                <button type="button" class="btn btn-warning" id="editModeBtn">
                    <i class="fas fa-edit me-1"></i> Mode Edit (Word)
                </button>
                @endif
                @if($visit && $canIssue && (auth()->user()->can($visit->isOngoing() ? 'visits.view' : 'visits.completed')))
                    <a href="{{ route('transaction.visits.show', $visit) }}" class="btn btn-outline-{{ $visit->status->badge() }}">
                        <i class="fas fa-route me-1"></i> Kunjungan: {{ $visit->status->label() }}
                    </a>
                @endif
                @if($canIssue)
                <button type="button" id="printBtn" class="btn btn-primary">
                    <i class="fas fa-print me-1"></i> Cetak Tagihan
                </button>
                @endif
            </div>
        </div>

        <x-card id="printArea">
            <!-- Kop Surat -->
            <div class="row mb-4 align-items-center" style="border-bottom: 3px solid #000; padding-bottom: 15px;">
                <div class="col-3 col-md-2 text-center">
                    <img src="{{ asset('images/logo-jr.png') }}" alt="Logo Jasa Raharja" class="img-fluid" style="max-height: 90px; width: auto;">
                </div>
                <div class="col-9 col-md-8 text-center">
                    <h4 class="fw-bold mb-1" style="color: #1e3a5f;">PT JASA RAHARJA</h4>
                    <h6 class="fw-bold mb-1">KANTOR WILAYAH JAWA TIMUR</h6>
                    <p class="mb-0 text-muted" style="font-size: 0.85rem;">
                        Jl. Diponegoro No. 98 - 100, Surabaya, Jawa Timur 60241<br>
                        Telp: (031) 5674063 | Email: jatim@jasaraharja.co.id
                    </p>
                </div>
                <div class="d-none d-md-block col-md-2"></div>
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
                        Berdasarkan catatan sistem kami, bersama ini kami sampaikan bahwa perusahaan Saudara memiliki kewajiban pembayaran <strong>Iuran Wajib Kendaraan Bermotor Umum (IWKBU)</strong> per tanggal <strong>{{ $billing->period_label }}</strong>.
                    </p>
                    <p class="mb-3 text-justify">
                        Adapun rincian kendaraan dan besaran tagihan yang harus diselesaikan adalah sebagai berikut:
                    </p>
                </div>
            </div>

            <!-- Tabel Kendaraan -->
            <div class="row">
                <div class="col-12 table-responsive">
                    <table class="table table-bordered table-striped">
                            @php
                                $hasArrears = $billing->items->max(function($item) {
                                    return $item->vehicle->arrears_months ?? 0;
                                }) > 1;
                            @endphp
                            <tr>
                                <th class="text-center" style="width: 5%">No</th>
                                <th>No. Polisi</th>
                                <th>Jenis Kendaraan</th>
                                <th>Tarif / Bln</th>
                                @if($hasArrears)
                                <th class="text-center">Bln Nunggak</th>
                                @endif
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
                                @if($hasArrears)
                                <td class="text-center">{{ $item->vehicle->arrears_months > 0 ? $item->vehicle->arrears_months : 1 }} Bulan</td>
                                @endif
                                <td class="text-end">{{ $item->formatted_amount }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="{{ $hasArrears ? 4 : 3 }}" class="text-end text-uppercase">Total Tagihan</th>
                                <th class="text-end fs-5">{{ $billing->formatted_total }}</th>
                            </tr>
                            <tr>
                                <th colspan="{{ $hasArrears ? 4 : 3 }}" class="text-end text-uppercase">Sudah Dibayar</th>
                                <th class="text-end text-success fs-5">Rp {{ number_format($billing->paid_amount, 0, ',', '.') }}</th>
                            </tr>
                            <tr>
                                <th colspan="{{ $hasArrears ? 4 : 3 }}" class="text-end text-uppercase">Sisa Tagihan</th>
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
                        @if($billing->status === \App\Enums\BillingStatus::PAID)
                            <strong class="text-success">LUNAS</strong>
                        @elseif($billing->status === \App\Enums\BillingStatus::PARTIAL)
                            <strong class="text-warning">BAYAR SEBAGIAN</strong>
                        @elseif($billing->status === \App\Enums\BillingStatus::CANCELLED)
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
                            <td><a href="{{ route('transaction.payments.show', $payment) }}">{{ $payment->payment_number }}</a></td>
                            <td>{{ $payment->payment_date->format('d/m/Y') }}</td>
                            <td>{{ $payment->payment_method->label() }}</td>
                            <td class="text-end">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                            <td><span class="badge bg-{{ $payment->status->badge() }}">{{ $payment->status->label() }}</span></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
        @endif
    </div>
</div>



@push('scripts')
<script>
    $(document).ready(function() {
        $('#printBtn').on('click', function () {
            @if($movesToOngoing)
            Swal.fire({
                title: 'Cetak tagihan?',
                html: 'Setelah dicetak, tagihan <strong>{{ e($billing->company?->name) }}</strong> dipindahkan ke tab <strong>On Going</strong> untuk ditindaklanjuti petugas (SPK, kunjungan, dan foto).',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#2b6cb0',
                cancelButtonColor: '#718096',
                confirmButtonText: 'Ya, Cetak',
                cancelButtonText: 'Batal',
            }).then(function (result) {
                if (!result.isConfirmed) return;
                $.post('{{ route('transaction.billings.print', $billing) }}').done(function (res) {
                    window.addEventListener('afterprint', function () { window.location.href = res.redirect; }, { once: true });
                    window.print();
                }).fail(function (xhr) {
                    Swal.fire('Gagal', xhr.responseJSON?.message || 'Tagihan gagal dipindahkan ke On Going.', 'error');
                });
            });
            @else
            window.print();
            @endif
        });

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

    });
</script>
@endpush

@endsection
