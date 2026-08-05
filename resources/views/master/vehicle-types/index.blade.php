@extends('layouts.app')

@section('title', 'Master Jenis Kendaraan')
@section('page-title', 'Master Jenis Kendaraan')

@section('breadcrumb')
    <li class="breadcrumb-item active">Master Data</li>
    <li class="breadcrumb-item active">Jenis Kendaraan</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <x-card>
            <x-slot name="header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title fw-semibold">Daftar Jenis Kendaraan</h3>
                    @can('vehicle_types.create')
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createModal">
                            <i class="fas fa-plus me-1"></i> Tambah Jenis Kendaraan
                        </button>
                    @endcan
                </div>
            </x-slot>

            <div class="table-responsive">
                <x-datatable id="vehicle-type-table" :url="route('master.vehicle-types.index')" :columns="[
                    ['data' => 'DT_RowIndex', 'name' => 'id', 'label' => 'No', 'width' => '5%', 'orderable' => false, 'searchable' => false],
                    ['data' => 'code', 'name' => 'code', 'label' => 'Kode Jenis', 'width' => '15%'],
                    ['data' => 'name', 'name' => 'name', 'label' => 'Nama Jenis', 'width' => '30%'],
                    ['data' => 'vehicles_count', 'name' => 'vehicles_count', 'label' => 'Jml Kendaraan', 'width' => '10%', 'searchable' => false],
                    ['data' => 'is_active', 'name' => 'is_active', 'label' => 'Status', 'width' => '10%', 'class' => 'text-center'],
                    ['data' => 'action', 'name' => 'action', 'label' => 'Aksi', 'width' => '15%', 'orderable' => false, 'searchable' => false, 'class' => 'text-center']
                ]">
                </x-datatable>
            </div>
        </x-card>
    </div>
</div>

{{-- Create Modal --}}
@can('vehicle_types.create')
<x-modal id="createModal" title="Tambah Jenis Kendaraan Baru">
    <form action="{{ route('master.vehicle-types.store') }}" method="POST" id="createForm">
        @csrf
        <div class="mb-3">
            <label for="code" class="form-label">Kode Jenis <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="code" name="code" value="{{ old('code') }}" required maxlength="50" placeholder="Contoh: BUS-AKAP">
        </div>
        <div class="mb-3">
            <label for="name" class="form-label">Nama Jenis <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="name" name="name" value="{{ old('name') }}" required maxlength="255" placeholder="Contoh: Bus Antar Kota Antar Provinsi">
        </div>
        <div class="mb-3">
            <label for="description" class="form-label">Deskripsi</label>
            <textarea class="form-control" id="description" name="description" rows="3">{{ old('description') }}</textarea>
        </div>
        <div class="mb-3">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" checked>
                <label class="form-check-label" for="is_active">Jenis Kendaraan Aktif</label>
            </div>
        </div>

        <x-slot name="footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Jenis Kendaraan</button>
        </x-slot>
    </form>
</x-modal>
@endcan

{{-- Edit Modal Placeholder --}}
@can('vehicle_types.edit')
<div id="editModalContainer"></div>
@endcan
@endsection

@push('scripts')
<script>
    function editVehicleType(vehicleType) {
        let updateUrl = `{{ route('master.vehicle-types.update', ':id') }}`.replace(':id', vehicleType.id);
        
        let bsModalHtml = \`
            <div class="modal fade" id="editModal" data-bs-backdrop="static" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Jenis Kendaraan: \${vehicleType.name}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <form action="\${updateUrl}" method="POST" id="editForm">
                                @csrf
                                @method('PUT')
                                <div class="mb-3">
                                    <label class="form-label">Kode Jenis <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="code" value="\${vehicleType.code}" required maxlength="50">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Nama Jenis <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="name" value="\${vehicleType.name}" required maxlength="255">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Deskripsi</label>
                                    <textarea class="form-control" name="description" rows="3">\${vehicleType.description || ''}</textarea>
                                </div>
                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" \${vehicleType.is_active ? 'checked' : ''}>
                                        <label class="form-check-label">Jenis Kendaraan Aktif</label>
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
        \`;

        $('#editModalContainer').html(bsModalHtml);
        let modal = new bootstrap.Modal(document.getElementById('editModal'));
        modal.show();
    }
</script>
@endpush
