@extends('layouts.app')

@php
    $billing = $payment->billing;
    $isPending = $payment->status === \App\Enums\PaymentStatus::PENDING;
    $canVerify = $isPending && auth()->user()->can('payments.verify');
    $exceedsOutstanding = $isPending && $payment->amount > $billing->outstanding_amount;
@endphp

@section('title', 'Pembayaran ' . $payment->payment_number)
@section('page-title', 'Verifikasi Pembayaran')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('transaction.payments.index') }}">Pembayaran</a></li>
    <li class="breadcrumb-item active">{{ $payment->payment_number }}</li>
@endsection

@section('content')
<div class="mb-3 d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
    <a href="{{ route('transaction.payments.index', $isPending ? ['status' => 'PENDING'] : []) }}" class="btn btn-secondary btn-sm">
        <i class="fas fa-arrow-left me-1"></i> Daftar Pembayaran
    </a>
    <span class="badge bg-{{ $payment->status->badge() }} {{ $isPending ? 'text-dark' : '' }} fs-6">{{ $payment->status->label() }}</span>
</div>

<div class="row">
    <div class="col-lg-7">
        <x-card>
            <x-slot name="header"><h3 class="card-title fw-semibold">Detail Pembayaran</h3></x-slot>
            <table class="table table-sm table-borderless mb-0">
                <tr><td class="text-muted" style="width: 40%">No. Pembayaran</td><td class="fw-semibold">{{ $payment->payment_number }}</td></tr>
                <tr><td class="text-muted">Tanggal Bayar</td><td>{{ $payment->payment_date?->format('d/m/Y') }}</td></tr>
                <tr><td class="text-muted">Nominal</td><td class="fw-bold fs-5 text-success">{{ $payment->formatted_amount }}</td></tr>
                <tr><td class="text-muted">Metode</td><td>{{ $payment->payment_method->label() }}</td></tr>
                <tr><td class="text-muted">No. Referensi</td><td>{{ $payment->reference_number ?: '-' }}</td></tr>
                <tr><td class="text-muted">Dicatat oleh</td><td>{{ $payment->createdBy?->name ?? '-' }} · {{ $payment->created_at?->format('d/m/Y H:i') }}</td></tr>
                @if($payment->notes)
                    <tr><td class="text-muted">Catatan</td><td>{{ $payment->notes }}</td></tr>
                @endif
            </table>
        </x-card>

        <x-card>
            <x-slot name="header"><h3 class="card-title fw-semibold">Rekening Pengirim</h3></x-slot>
            @if($payment->bank_name || $payment->account_number || $payment->account_name)
                <table class="table table-sm table-borderless mb-0">
                    <tr><td class="text-muted" style="width: 40%">Bank</td><td>{{ $payment->bank_name ?: '-' }}</td></tr>
                    <tr><td class="text-muted">No. Rekening</td><td class="fw-semibold">{{ $payment->account_number ?: '-' }}</td></tr>
                    <tr><td class="text-muted">Atas Nama</td><td>{{ $payment->account_name ?: '-' }}</td></tr>
                </table>
            @else
                <p class="text-muted mb-0">Tidak ada data rekening (metode {{ strtolower($payment->payment_method->label()) }}).</p>
            @endif
        </x-card>

        <x-card>
            <x-slot name="header"><h3 class="card-title fw-semibold">Bukti Pembayaran</h3></x-slot>
            @if(!$payment->proof_file)
                <p class="text-muted mb-0"><i class="fas fa-exclamation-triangle text-warning me-1"></i> Petugas tidak mengunggah bukti pembayaran.</p>
            @elseif($proofIsImage)
                <a href="{{ route('transaction.payments.proof', $payment) }}" target="_blank" title="Buka ukuran penuh">
                    <img src="{{ route('transaction.payments.proof', $payment) }}" alt="Bukti pembayaran" class="img-fluid rounded border" style="max-height: 520px;">
                </a>
                <div class="mt-2"><a href="{{ route('transaction.payments.proof', $payment) }}" target="_blank" class="fs-sm"><i class="fas fa-external-link-alt me-1"></i> Buka ukuran penuh</a></div>
            @else
                <div class="ratio d-none d-md-block border rounded" style="--bs-aspect-ratio: 120%;">
                    <iframe src="{{ route('transaction.payments.proof', $payment) }}" title="Bukti pembayaran"></iframe>
                </div>
                <a href="{{ route('transaction.payments.proof', $payment) }}" target="_blank" class="btn btn-outline-primary btn-sm mt-2">
                    <i class="fas fa-file-pdf me-1"></i> Buka bukti (PDF)
                </a>
            @endif
        </x-card>
    </div>

    <div class="col-lg-5">
        <x-card>
            <x-slot name="header"><h3 class="card-title fw-semibold">Tagihan</h3></x-slot>
            <table class="table table-sm table-borderless mb-0">
                <tr><td class="text-muted" style="width: 45%">No. Tagihan</td><td class="fw-semibold">{{ $billing->billing_number }}</td></tr>
                <tr><td class="text-muted">Perusahaan</td><td>{{ $billing->company?->name ?? '-' }}</td></tr>
                <tr><td class="text-muted">Total Tagihan</td><td>{{ $billing->formatted_total }}</td></tr>
                <tr><td class="text-muted">Sudah Terverifikasi</td><td>Rp {{ number_format($billing->paid_amount, 0, ',', '.') }}</td></tr>
                <tr><td class="text-muted">Sisa Tagihan</td><td class="fw-semibold text-danger">{{ $billing->formatted_outstanding }}</td></tr>
                <tr><td class="text-muted">Status Tagihan</td><td><span class="badge bg-{{ $billing->status->badge() }}">{{ $billing->status->label() }}</span></td></tr>
                @if($isPending)
                    @php $after = max(0, $billing->outstanding_amount - $payment->amount); @endphp
                    <tr class="border-top"><td class="text-muted">Sisa jika disetujui</td><td class="fw-semibold">Rp {{ number_format($after, 0, ',', '.') }} ({{ $after <= 0 ? 'Lunas' : 'Bayar Sebagian' }})</td></tr>
                @endif
            </table>
        </x-card>

        @if($canVerify)
            <x-card>
                <x-slot name="header"><h3 class="card-title fw-semibold">Keputusan Verifikasi</h3></x-slot>
                @if($exceedsOutstanding)
                    <div class="alert alert-danger fs-sm">Nominal melebihi sisa tagihan, pembayaran ini tidak bisa disetujui. Tolak dan minta petugas mencatat ulang.</div>
                @else
                    <p class="fs-sm text-muted">Cocokkan nominal, rekening pengirim, dan bukti dengan mutasi rekening sebelum menyetujui.</p>
                @endif
                <form method="POST" action="{{ route('transaction.payments.verify', $payment) }}" id="approveForm">
                    @csrf
                    <input type="hidden" name="decision" value="approve">
                </form>
                <form method="POST" action="{{ route('transaction.payments.verify', $payment) }}" id="rejectForm">
                    @csrf
                    <input type="hidden" name="decision" value="reject">
                    <input type="hidden" name="rejection_reason" id="rejectionReason">
                </form>
                <div class="d-flex flex-wrap" style="gap: 8px;">
                    <button type="button" class="btn btn-success flex-fill" id="approveBtn" @disabled($exceedsOutstanding)>
                        <i class="fas fa-check-circle me-1"></i> Setujui
                    </button>
                    <button type="button" class="btn btn-outline-danger flex-fill" id="rejectBtn">
                        <i class="fas fa-times-circle me-1"></i> Tolak
                    </button>
                </div>
            </x-card>
        @endif

        @if($payment->verifications->isNotEmpty())
            <x-card>
                <x-slot name="header"><h3 class="card-title fw-semibold">Riwayat Verifikasi</h3></x-slot>
                @foreach($payment->verifications as $verification)
                    @php $vStatus = \App\Enums\PaymentStatus::tryFrom($verification->status); @endphp
                    <div class="mb-2 fs-sm">
                        <span class="badge bg-{{ $vStatus?->badge() ?? 'secondary' }}">{{ $vStatus?->label() ?? $verification->status }}</span>
                        oleh {{ $verification->verifiedBy?->name ?? '-' }} · {{ $verification->verified_at?->format('d/m/Y H:i') }}
                        @if($verification->rejection_reason)
                            <div class="text-muted mt-1">Alasan: {{ $verification->rejection_reason }}</div>
                        @endif
                    </div>
                @endforeach
            </x-card>
        @endif

        @if($billing->payments->count() > 1)
            <x-card>
                <x-slot name="header"><h3 class="card-title fw-semibold">Pembayaran Lain untuk Tagihan Ini</h3></x-slot>
                @foreach($billing->payments->where('id', '!=', $payment->id) as $other)
                    <div class="d-flex justify-content-between align-items-center fs-sm py-1 flex-wrap" style="gap: 4px;">
                        <a href="{{ route('transaction.payments.show', $other) }}">{{ $other->payment_date?->format('d/m/Y') }} · {{ $other->formatted_amount }}</a>
                        <span class="badge bg-{{ $other->status->badge() }}">{{ $other->status->label() }}</span>
                    </div>
                @endforeach
            </x-card>
        @endif
    </div>
</div>
@endsection

@if($canVerify)
@push('scripts')
<script>
    $('#approveBtn').on('click', function () {
        Swal.fire({
            title: 'Setujui pembayaran?',
            html: @json('Nominal ' . $payment->formatted_amount . ' akan dicatat sebagai terbayar pada tagihan ' . $billing->billing_number . '.'),
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, setujui',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#198754',
        }).then(result => { if (result.isConfirmed) document.getElementById('approveForm').submit(); });
    });

    $('#rejectBtn').on('click', function () {
        Swal.fire({
            title: 'Tolak pembayaran',
            input: 'textarea',
            inputLabel: 'Alasan penolakan',
            inputPlaceholder: 'Contoh: nominal di bukti transfer tidak sesuai',
            showCancelButton: true,
            confirmButtonText: 'Tolak',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dc3545',
            inputValidator: value => !value.trim() ? 'Alasan penolakan wajib diisi' : undefined,
        }).then(result => {
            if (!result.isConfirmed) return;
            $('#rejectionReason').val(result.value.trim());
            document.getElementById('rejectForm').submit();
        });
    });
</script>
@endpush
@endif
