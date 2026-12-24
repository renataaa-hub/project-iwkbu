@extends('layouts.app')

@section('title', 'Master Tarif')
@section('page-title', 'Master Tarif')

@section('breadcrumb')
    <li class="breadcrumb-item active">Master Data</li>
    <li class="breadcrumb-item active">Tarif</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <x-card>
            <x-slot name="header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title fw-semibold">Daftar Tarif IWKBU</h3>
                    @can('tariffs.create')
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createModal">
                            <i class="fas fa-plus me-1"></i> Tambah Tarif
                        </button>
                    @endcan
                </div>
            </x-slot>

            <div class="table-responsive">
                <x-datatable id="tariff-table" :url="route('master.tariffs.index')" :columns="[
                    ['data' => 'DT_RowIndex', 'name' => 'id', 'label' => 'No', 'width' => '5%', 'orderable' => true, 'searchable' => false],
                    ['data' => 'code', 'name' => 'code', 'label' => 'Kode Tarif', 'width' => '10%'],
                    ['data' => 'name', 'name' => 'name', 'label' => 'Nama Tarif', 'width' => '20%'],
                    ['data' => 'vehicle_type_name', 'name' => 'vehicleType.name', 'label' => 'Jenis Kendaraan', 'width' => '15%'],
                    ['data' => 'amount', 'name' => 'amount', 'label' => 'Nominal', 'width' => '10%', 'class' => 'text-end'],
                    ['data' => 'effective_date', 'name' => 'effective_date', 'label' => 'Mulai Berlaku', 'width' => '10%', 'class' => 'text-center'],
                    ['data' => 'is_active', 'name' => 'is_active', 'label' => 'Status', 'width' => '10%', 'class' => 'text-center'],
                    ['data' => 'action', 'name' => 'action', 'label' => 'Aksi', 'width' => '15%', 'orderable' => false, 'searchable' => false, 'class' => 'text-center']
                ]">
                </x-datatable>
            </div>
        </x-card>
    </div>
</div>

{{-- Create Modal --}}
@can('tariffs.create')
<x-modal id="createModal" title="Tambah Tarif Baru">
    <form action="{{ route('master.tariffs.store') }}" method="POST" id="createForm">
        @csrf
        <div class="mb-3">
            <label for="vehicle_type_id" class="form-label">Jenis Kendaraan <span class="text-danger">*</span></label>
            <select class="form-select" id="vehicle_type_id" name="vehicle_type_id" required>
                <option value="">-- Pilih Jenis Kendaraan --</option>
                @foreach($vehicleTypes as $vt)
                    <option value="{{ $vt->id }}" {{ old('vehicle_type_id') == $vt->id ? 'selected' : '' }}>{{ $vt->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-3">
            <label for="code" class="form-label">Kode Tarif <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="code" name="code" value="{{ old('code') }}" required maxlength="50" placeholder="Contoh: TRF-BUS-AKAP">
        </div>
        <div class="mb-3">
            <label for="name" class="form-label">Nama Tarif <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="name" name="name" value="{{ old('name') }}" required maxlength="255" placeholder="Contoh: Tarif Dasar Bus AKAP">
        </div>
        <div class="mb-3">
            <label for="amount" class="form-label">Nominal Tarif (Rp) <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="amount" name="amount" value="{{ old('amount') }}" required>
        </div>
        <div class="row mb-3">
            <div class="col-md-6">
                <label for="effective_date" class="form-label">Mulai Berlaku <span class="text-danger">*</span></label>
                <input type="date" class="form-control" id="effective_date" name="effective_date" value="{{ old('effective_date', date('Y-m-d')) }}" required>
            </div>
            <div class="col-md-6">
                <label for="end_date" class="form-label">Selesai Berlaku</label>
                <input type="date" class="form-control" id="end_date" name="end_date" value="{{ old('end_date') }}">
                <small class="text-muted d-block mt-1">Kosongkan jika berlaku selamanya</small>
            </div>
        </div>
        <div class="mb-3">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" checked>
                <label class="form-check-label" for="is_active">Tarif Aktif</label>
            </div>
        </div>

        <x-slot name="footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Tarif</button>
        </x-slot>
    </form>
</x-modal>
@endcan

{{-- Edit Modal Placeholder --}}
@can('tariffs.edit')
<div id="editModalContainer"></div>
@endcan
@endsection

@push('scripts')
<script>
    // Format Rupiah
    $('#amount').on('keyup', function(){
        this.value = formatRupiah(this.value);
    });

    function formatRupiah(angka, prefix){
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
        return prefix == undefined ? rupiah : (rupiah ? 'Rp. ' + rupiah : '');
    }

    function editTariff(tariff) {
        let updateUrl = `{{ route('master.tariffs.update', ':id') }}`.replace(':id', tariff.id);
        
        let vtOptions = '';
        let vehicleTypeOptions = '';
        @foreach($vehicleTypes as $vt)
            vehicleTypeOptions += `<option value="{{ $vt->id }}" ${tariff.vehicle_type_id == {{ $vt->id }} ? 'selected' : ''}>{{ $vt->name }}</option>`;
        @endforeach

        // amount dari server berbentuk desimal ("35000.00"); ambil bilangan bulatnya dulu,
        // karena server membuang semua karakter selain angka (35000.00 -> 3500000)
        let formattedAmount = formatRupiah(String(Math.round(parseFloat(tariff.amount) || 0)));

        let bsModalHtml = `
            <div class="modal fade" id="editModal" data-bs-backdrop="static" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Tarif: ${tariff.code}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <form action="${updateUrl}" method="POST" id="editForm">
                                @csrf
                                @method('PUT')
                                <div class="mb-3">
                                    <label class="form-label">Jenis Kendaraan <span class="text-danger">*</span></label>
                                    <select class="form-select" name="vehicle_type_id" required>
                                        <option value="">-- Pilih Jenis Kendaraan --</option>
                                        ${vehicleTypeOptions}
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Kode Tarif <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="code" id="edit_code" required maxlength="50">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Nama Tarif <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="name" id="edit_name" required maxlength="255">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Nominal Tarif (Rp) <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="text" class="form-control format-rupiah" name="amount" id="edit_amount" value="${formattedAmount}" required>
                                    </div>
                                    <div class="form-text">Masukkan angka saja. Contoh: 150000</div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Mulai Berlaku <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" name="effective_date" id="edit_effective_date" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Selesai Berlaku</label>
                                        <input type="date" class="form-control" name="end_date" id="edit_end_date">
                                        <small class="text-muted d-block mt-1">Kosongkan jika berlaku selamanya</small>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" ${tariff.is_active ? 'checked' : ''}>
                                        <label class="form-check-label">Tarif Aktif</label>
                                    </div>
                                </div>
                                <div class="text-end mt-4">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        `;

        $('#editModalContainer').html(bsModalHtml);

        // Isi lewat .val() agar tanda kutip di nama/kode tidak merusak HTML
        $('#edit_code').val(tariff.code);
        $('#edit_name').val(tariff.name);
        $('#edit_effective_date').val(tariff.effective_date || '');
        $('#edit_end_date').val(tariff.end_date || '');

        $('#edit_amount').on('keyup', function(){
            this.value = formatRupiah(this.value);
        });

        $('#editModal').modal('show');
    }
</script>
@endpush
