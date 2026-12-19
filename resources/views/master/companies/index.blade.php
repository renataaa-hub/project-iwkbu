@extends('layouts.app')

@section('title', 'Master Perusahaan')
@section('page-title', 'Master Perusahaan')

@section('breadcrumb')
    <li class="breadcrumb-item active">Master Data</li>
    @if($filterBranch)
        <li class="breadcrumb-item"><a href="{{ route('master.branches.index') }}">Cabang</a></li>
        <li class="breadcrumb-item"><a href="{{ route('master.companies.index') }}">Perusahaan</a></li>
        <li class="breadcrumb-item active">{{ $filterBranch->name }}</li>
    @else
        <li class="breadcrumb-item active">Perusahaan</li>
    @endif
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <x-card>
            <x-slot name="header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title fw-semibold">Daftar Perusahaan Angkutan Umum</h3>
                    @can('companies.create')
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createModal">
                            <i class="fas fa-plus me-1"></i> Tambah Perusahaan
                        </button>
                    @endcan
                </div>
            </x-slot>

            @include('master._drill_filter', [
                'filters' => ['Cabang' => $filterBranch?->name],
                'resetUrl' => route('master.companies.index'),
            ])
            @if($filterBranch)
                <p class="text-muted fs-sm mb-2">Klik nama perusahaan untuk melihat kendaraannya di {{ $filterBranch->name }}. Jumlah kendaraan dihitung untuk cabang ini.</p>
            @endif

            <div class="table-responsive">
                <x-datatable id="company-table" :url="route('master.companies.index', request()->only('branch_id'))" :default-order="[[4, 'desc']]" :columns="[
                    ['data' => 'DT_RowIndex', 'name' => 'id', 'label' => 'No', 'width' => '5%', 'orderable' => true, 'searchable' => false],
                    ['data' => 'code', 'name' => 'code', 'label' => 'Kode', 'width' => '10%'],
                    ['data' => 'name', 'name' => 'name', 'label' => 'Nama Perusahaan', 'width' => '25%'],
                    ['data' => 'npwp', 'name' => 'npwp', 'label' => 'NPWP', 'width' => '15%'],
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
@can('companies.create')
<x-modal id="createModal" title="Tambah Perusahaan Baru" size="modal-lg">
    <form action="{{ route('master.companies.store') }}" method="POST" id="createForm">
        @csrf
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="code" class="form-label">Kode Perusahaan <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="code" name="code" value="{{ old('code') }}" required maxlength="50" placeholder="Contoh: PO-001">
            </div>
            <div class="col-md-6 mb-3">
                <label for="name" class="form-label">Nama Perusahaan <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="name" name="name" value="{{ old('name') }}" required maxlength="255" placeholder="Contoh: PT Angkutan Jaya">
            </div>
        </div>
        <div class="mb-3">
            <label for="address" class="form-label">Alamat Lengkap <span class="text-danger">*</span></label>
            <textarea class="form-control" id="address" name="address" rows="3" required>{{ old('address') }}</textarea>
        </div>
        <div class="row">
            <div class="col-md-4 mb-3">
                <label for="npwp" class="form-label">NPWP</label>
                <input type="text" class="form-control" id="npwp" name="npwp" value="{{ old('npwp') }}" maxlength="50" placeholder="00.000.000.0-000.000">
            </div>
            <div class="col-md-4 mb-3">
                <label for="phone" class="form-label">Nomor Telepon</label>
                <input type="text" class="form-control" id="phone" name="phone" value="{{ old('phone') }}" maxlength="50">
            </div>
            <div class="col-md-4 mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" maxlength="255">
            </div>
        </div>
        <div class="mb-3">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" checked>
                <label class="form-check-label" for="is_active">Perusahaan Aktif</label>
            </div>
        </div>

        <x-slot name="footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Perusahaan</button>
        </x-slot>
    </form>
</x-modal>
@endcan

{{-- Edit Modal Placeholder --}}
@can('companies.edit')
<div id="editModalContainer"></div>
@endcan
@endsection

@push('scripts')
<script>
    function editCompany(company) {
        let updateUrl = `{{ route('master.companies.update', ':id') }}`.replace(':id', company.id);
        
        let bsModalHtml = `
            <div class="modal fade" id="editModal" data-bs-backdrop="static" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Perusahaan: ${company.name}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <form action="${updateUrl}" method="POST" id="editForm">
                                @csrf
                                @method('PUT')
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Kode Perusahaan <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="code" value="${company.code}" required maxlength="50">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nama Perusahaan <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="name" value="${company.name}" required maxlength="255">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Alamat Lengkap <span class="text-danger">*</span></label>
                                    <textarea class="form-control" name="address" rows="3" required>${company.address}</textarea>
                                </div>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">NPWP</label>
                                        <input type="text" class="form-control" name="npwp" value="${company.npwp || ''}" maxlength="50">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nomor Telepon</label>
                                        <input type="text" class="form-control" name="phone" value="${company.phone || ''}" maxlength="50">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" name="email" value="${company.email || ''}" maxlength="255">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" ${company.is_active ? 'checked' : ''}>
                                        <label class="form-check-label">Perusahaan Aktif</label>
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
        $('#editModal').modal('show');
    }
</script>
@endpush
