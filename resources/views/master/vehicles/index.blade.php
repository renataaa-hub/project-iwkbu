@extends('layouts.app')

@section('title', 'Master Kendaraan')
@section('page-title', 'Master Kendaraan')

@section('breadcrumb')
    <li class="breadcrumb-item active">Master Data</li>
    @if($filterBranch)
        <li class="breadcrumb-item"><a href="{{ route('master.branches.index') }}">Cabang</a></li>
        <li class="breadcrumb-item"><a href="{{ route('master.companies.index', ['branch_id' => $filterBranch->id]) }}">{{ $filterBranch->name }}</a></li>
    @elseif($filterCompany)
        <li class="breadcrumb-item"><a href="{{ route('master.companies.index') }}">Perusahaan</a></li>
    @elseif($filterVehicleType)
        <li class="breadcrumb-item"><a href="{{ route('master.vehicle-types.index') }}">Jenis Kendaraan</a></li>
    @endif
    @if($filterCompany || $filterVehicleType)
        <li class="breadcrumb-item active">{{ $filterCompany?->name ?? $filterVehicleType?->name }}</li>
    @else
        <li class="breadcrumb-item active">Kendaraan</li>
    @endif
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <x-card>
            <x-slot name="header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title fw-semibold">Daftar Kendaraan Angkutan Umum</h3>
                    @can('vehicles.create')
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createModal">
                            <i class="fas fa-plus me-1"></i> Tambah Kendaraan
                        </button>
                    @endcan
                </div>
            </x-slot>

            @include('master._drill_filter', [
                'filters' => [
                    'Cabang' => $filterBranch?->name,
                    'Perusahaan' => $filterCompany?->name,
                    'Jenis' => $filterVehicleType?->name,
                ],
                'resetUrl' => route('master.vehicles.index'),
            ])

            <div class="table-responsive">
                <x-datatable id="vehicle-table" :url="route('master.vehicles.index', request()->only(['company_id', 'branch_id', 'vehicle_type_id']))" :columns="[
                    ['data' => 'DT_RowIndex', 'name' => 'id', 'label' => 'No', 'width' => '5%', 'orderable' => true, 'searchable' => false],
                    ['data' => 'plate_number', 'name' => 'plate_number', 'label' => 'Nomor Polisi', 'width' => '10%'],
                    ['data' => 'company_name', 'name' => 'company.name', 'label' => 'Perusahaan', 'width' => '20%'],
                    ['data' => 'vehicle_type_name', 'name' => 'vehicleType.name', 'label' => 'Jenis', 'width' => '15%'],
                    ['data' => 'branch_counter', 'name' => 'branch.name', 'label' => 'Cabang / Wilayah', 'width' => '20%'],
                    ['data' => 'is_active', 'name' => 'is_active', 'label' => 'Status', 'width' => '10%', 'class' => 'text-center'],
                    ['data' => 'action', 'name' => 'action', 'label' => 'Aksi', 'width' => '15%', 'orderable' => false, 'searchable' => false, 'class' => 'text-center']
                ]">
                </x-datatable>
            </div>
        </x-card>
    </div>
</div>

{{-- Create Modal --}}
@can('vehicles.create')
<x-modal id="createModal" title="Tambah Kendaraan Baru" size="modal-xl">
    <form action="{{ route('master.vehicles.store') }}" method="POST" id="createForm">
        @csrf
        <div class="row">
            <div class="col-md-4 mb-3">
                <label for="plate_number" class="form-label">Nomor Polisi <span class="text-danger">*</span></label>
                <input type="text" class="form-control text-uppercase" id="plate_number" name="plate_number" value="{{ old('plate_number') }}" required maxlength="20" placeholder="B 1234 ABC">
            </div>
            <div class="col-md-4 mb-3">
                <label for="company_id" class="form-label">Perusahaan <span class="text-danger">*</span></label>
                <select class="form-select" id="company_id" name="company_id" required>
                    <option value="">-- Pilih Perusahaan --</option>
                    @foreach($companies as $company)
                        <option value="{{ $company->id }}" {{ old('company_id') == $company->id ? 'selected' : '' }}>{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 mb-3">
                <label for="branch_id" class="form-label">Cabang / Wilayah <span class="text-danger">*</span></label>
                <select class="form-select" id="branch_id" name="branch_id" required>
                    <option value="">-- Pilih Cabang --</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="vehicle_type_id" class="form-label">Jenis Kendaraan <span class="text-danger">*</span></label>
                <select class="form-select" id="vehicle_type_id" name="vehicle_type_id" required onchange="filterTariffs(this.value, 'tariff_id')">
                    <option value="">-- Pilih Jenis Kendaraan --</option>
                    @foreach($vehicleTypes as $vt)
                        <option value="{{ $vt->id }}" {{ old('vehicle_type_id') == $vt->id ? 'selected' : '' }}>{{ $vt->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label for="tariff_id" class="form-label">Tarif Berlaku <span class="text-danger">*</span></label>
                <select class="form-select" id="tariff_id" name="tariff_id" required>
                    <option value="">-- Pilih Tarif --</option>
                    {{-- Tariffs populated by JS --}}
                </select>
            </div>
        </div>
        <div class="mb-3">
            <label for="route" class="form-label">Trayek / Rute</label>
            <input type="text" class="form-control" id="route" name="route" value="{{ old('route') }}" maxlength="255" placeholder="Contoh: Jakarta - Bandung">
        </div>
        <div class="row">
            <div class="col-md-4 mb-3">
                <label for="registration_date" class="form-label">Tanggal Registrasi</label>
                <input type="date" class="form-control" id="registration_date" name="registration_date" value="{{ old('registration_date') }}">
            </div>
            <div class="col-md-4 mb-3">
                <label for="expiry_date" class="form-label">Tanggal Jatuh Tempo Izin</label>
                <input type="date" class="form-control" id="expiry_date" name="expiry_date" value="{{ old('expiry_date') }}">
            </div>
            <div class="col-md-4 mb-3 d-flex align-items-end">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" checked>
                    <label class="form-check-label" for="is_active">Kendaraan Aktif</label>
                </div>
            </div>
        </div>

        <x-slot name="footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Kendaraan</button>
        </x-slot>
    </form>
</x-modal>
@endcan

{{-- Edit Modal Placeholder --}}
@can('vehicles.edit')
<div id="editModalContainer"></div>
@endcan
@endsection

@push('scripts')
<script>
    // Data tariffs untuk filtering di client side
    const allTariffs = @json($tariffs);

    function filterTariffs(vehicleTypeId, targetSelectId, selectedTariffId = null) {
        let select = $('#' + targetSelectId);
        select.empty();
        select.append('<option value="">-- Pilih Tarif --</option>');
        
        if (!vehicleTypeId) return;

        let filtered = allTariffs.filter(t => t.vehicle_type_id == vehicleTypeId);
        
        filtered.forEach(t => {
            let amount = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(t.amount);
            let selected = (selectedTariffId && selectedTariffId == t.id) ? 'selected' : '';
            select.append(`<option value="${t.id}" ${selected}>${t.name} (${amount})</option>`);
        });
    }

    // Initialize create modal tariff filtering if old value exists
    $(document).ready(function() {
        let oldVtId = "{{ old('vehicle_type_id') }}";
        let oldTariffId = "{{ old('tariff_id') }}";
        if (oldVtId) {
            filterTariffs(oldVtId, 'tariff_id', oldTariffId);
        }
    });

    function editVehicle(vehicle) {
        let updateUrl = `{{ route('master.vehicles.update', ':id') }}`.replace(':id', vehicle.id);
        
        let compOptions = '';
        @foreach($companies as $company)
            compOptions += `<option value="{{ $company->id }}" ${vehicle.company_id == {{ $company->id }} ? 'selected' : ''}>{{ $company->name }}</option>`;
        @endforeach

        let vtOptions = '';
        @foreach($vehicleTypes as $vt)
            vtOptions += `<option value="{{ $vt->id }}" ${vehicle.vehicle_type_id == {{ $vt->id }} ? 'selected' : ''}>{{ $vt->name }}</option>`;
        @endforeach

        let branchOptions = '';
        @foreach($branches as $branch)
            branchOptions += `<option value="{{ $branch->id }}" ${vehicle.branch_id == {{ $branch->id }} ? 'selected' : ''}>{{ $branch->name }}</option>`;
        @endforeach

        let bsModalHtml = `
            <div class="modal fade" id="editModal" data-bs-backdrop="static" tabindex="-1">
                <div class="modal-dialog modal-xl">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Kendaraan: \${vehicle.plate_number}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <form action="\${updateUrl}" method="POST" id="editForm">
                                @csrf
                                @method('PUT')
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nomor Polisi <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control text-uppercase" name="plate_number" value="\${vehicle.plate_number}" required maxlength="20">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Perusahaan <span class="text-danger">*</span></label>
                                        <select class="form-select" name="company_id" required>
                                            <option value="">-- Pilih Perusahaan --</option>
                                            \${compOptions}
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Cabang / Wilayah <span class="text-danger">*</span></label>
                                        <select class="form-select" name="branch_id" required>
                                            <option value="">-- Pilih Cabang --</option>
                                            \${branchOptions}
                                        </select>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Jenis Kendaraan <span class="text-danger">*</span></label>
                                        <select class="form-select" name="vehicle_type_id" required onchange="filterTariffs(this.value, 'edit_tariff_id')">
                                            <option value="">-- Pilih Jenis Kendaraan --</option>
                                            \${vtOptions}
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Tarif Berlaku <span class="text-danger">*</span></label>
                                        <select class="form-select" id="edit_tariff_id" name="tariff_id" required>
                                            <option value="">-- Pilih Tarif --</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Trayek / Rute</label>
                                    <input type="text" class="form-control" name="route" value="\${vehicle.route || ''}" maxlength="255">
                                </div>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Tanggal Registrasi</label>
                                        <input type="date" class="form-control" name="registration_date" value="\${vehicle.registration_date || ''}">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Tanggal Jatuh Tempo Izin</label>
                                        <input type="date" class="form-control" name="expiry_date" value="\${vehicle.expiry_date || ''}">
                                    </div>
                                    <div class="col-md-4 mb-3 d-flex align-items-end">
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" \${vehicle.is_active ? 'checked' : ''}>
                                            <label class="form-check-label">Kendaraan Aktif</label>
                                        </div>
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
        
        // Populate tariffs for the edit modal
        filterTariffs(vehicle.vehicle_type_id, 'edit_tariff_id', vehicle.tariff_id);

        let modal = new bootstrap.Modal(document.getElementById('editModal'));
        modal.show();
    }
</script>
@endpush
