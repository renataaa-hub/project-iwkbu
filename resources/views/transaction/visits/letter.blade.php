@extends('layouts.app')

@section('title', 'Surat Perintah Kerja')
@section('page-title', 'Surat Perintah Kerja (SPK)')

@section('breadcrumb')
    <li class="breadcrumb-item active">Penagihan</li>
    <li class="breadcrumb-item"><a href="{{ route('transaction.visits.ongoing') }}">On Going</a></li>
    <li class="breadcrumb-item"><a href="{{ route('transaction.visits.show', $visit) }}">{{ $visit->company?->name }}</a></li>
    <li class="breadcrumb-item active">SPK</li>
@endsection

@section('content')
<form action="{{ route('transaction.visits.letter.update', $visit) }}" method="POST">
    @csrf
    @method('PUT')

    <x-card>
        <x-slot name="header">
            <h3 class="card-title fw-semibold mb-1">Data Surat</h3>
            <small class="text-muted d-block">
                Perusahaan tujuan, nomor tagihan, dan daftar kendaraan diisi otomatis dari tagihan
                <strong>{{ $visit->billing?->billing_number }}</strong> untuk <strong>{{ $visit->company?->name }}</strong>.
            </small>
        </x-slot>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Nomor Surat <span class="text-danger">*</span></label>
                <input type="text" name="letter_number" class="form-control" value="{{ old('letter_number', $suggestedNumber) }}" required maxlength="100">
                <small class="text-muted">Nomor diusulkan otomatis; sesuaikan dengan penomoran kantor bila perlu.</small>
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Tanggal Surat <span class="text-danger">*</span></label>
                <input type="date" name="letter_date" class="form-control" value="{{ old('letter_date', $visit->letter_date?->format('Y-m-d') ?? now(config('iwkbu.visit.timezone'))->format('Y-m-d')) }}" required>
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Tanggal Kunjungan <span class="text-danger">*</span></label>
                <input type="date" name="visit_date" class="form-control" value="{{ old('visit_date', $visit->visit_date?->format('Y-m-d') ?? now(config('iwkbu.visit.timezone'))->format('Y-m-d')) }}" required>
            </div>
        </div>
    </x-card>

    <x-card>
        <x-slot name="header">
            <div class="d-flex justify-content-between align-items-center">
                <h3 class="card-title fw-semibold mb-0">Petugas yang Ditugaskan</h3>
                <button type="button" class="btn btn-outline-primary btn-sm" id="addOfficer"><i class="fas fa-plus me-1"></i> Tambah Petugas</button>
            </div>
        </x-slot>

        <div id="officerList">
            @foreach(old('officers', $officers) as $i => $officer)
                <div class="row g-2 mb-2 officer-row">
                    <div class="col-md-5"><input type="text" name="officers[{{ $i }}][name]" class="form-control" placeholder="Nama petugas" value="{{ $officer['name'] ?? '' }}" maxlength="150"></div>
                    <div class="col-md-3"><input type="text" name="officers[{{ $i }}][nip]" class="form-control" placeholder="NIP / NPP" value="{{ $officer['nip'] ?? '' }}" maxlength="50"></div>
                    <div class="col-md-3"><input type="text" name="officers[{{ $i }}][position]" class="form-control" placeholder="Jabatan" value="{{ $officer['position'] ?? '' }}" maxlength="100"></div>
                    <div class="col-md-1"><button type="button" class="btn btn-outline-danger w-100 remove-officer" title="Hapus"><i class="fas fa-times"></i></button></div>
                </div>
            @endforeach
        </div>
    </x-card>

    <x-card>
        <x-slot name="header">
            <h3 class="card-title fw-semibold mb-0">Uraian Tugas &amp; Pemberi Perintah</h3>
        </x-slot>

        <div class="mb-3">
            <label class="form-label">Uraian Tugas Tambahan</label>
            <textarea name="letter_notes" class="form-control" rows="4" maxlength="3000" placeholder="Opsional. Akan ditambahkan setelah uraian tugas standar.">{{ old('letter_notes', $visit->letter_notes) }}</textarea>
            <small class="text-muted">
                Uraian standar yang selalu tercantum: menyampaikan surat tagihan IWKBU, memverifikasi kondisi setiap kendaraan,
                meminta tanda tangan dan stempel perusahaan pada SPK, serta mendokumentasikan kunjungan.
            </small>
        </div>
        <div class="row">
            <div class="col-md-5 mb-3">
                <label class="form-label">Nama Pemberi Perintah <span class="text-danger">*</span></label>
                <input type="text" name="signer_name" class="form-control" value="{{ old('signer_name', $visit->signer_name) }}" required maxlength="150">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Jabatan <span class="text-danger">*</span></label>
                <input type="text" name="signer_position" class="form-control" value="{{ old('signer_position', $visit->signer_position ?? 'Kepala Bagian Operasional') }}" required maxlength="150">
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">NIP / NPP</label>
                <input type="text" name="signer_nip" class="form-control" value="{{ old('signer_nip', $visit->signer_nip) }}" maxlength="50">
            </div>
        </div>
    </x-card>

    <div class="d-flex justify-content-between mb-4">
        <a href="{{ route('transaction.visits.show', $visit) }}" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i> Kembali</a>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan SPK</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
    $(function () {
        let index = $('#officerList .officer-row').length;

        $('#addOfficer').on('click', function () {
            $('#officerList').append(`
                <div class="row g-2 mb-2 officer-row">
                    <div class="col-md-5"><input type="text" name="officers[${index}][name]" class="form-control" placeholder="Nama petugas" maxlength="150"></div>
                    <div class="col-md-3"><input type="text" name="officers[${index}][nip]" class="form-control" placeholder="NIP / NPP" maxlength="50"></div>
                    <div class="col-md-3"><input type="text" name="officers[${index}][position]" class="form-control" placeholder="Jabatan" maxlength="100"></div>
                    <div class="col-md-1"><button type="button" class="btn btn-outline-danger w-100 remove-officer" title="Hapus"><i class="fas fa-times"></i></button></div>
                </div>`);
            index++;
        });

        $('#officerList').on('click', '.remove-officer', function () {
            if ($('#officerList .officer-row').length > 1) {
                $(this).closest('.officer-row').remove();
            }
        });
    });
</script>
@endpush
