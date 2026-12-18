@extends('layouts.app')

@section('title', 'Master Cabang')
@section('page-title', 'Master Cabang')

@section('breadcrumb')
    <li class="breadcrumb-item active">Master Data</li>
    <li class="breadcrumb-item active">Cabang</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <x-card>
            <x-slot name="header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title fw-semibold">Daftar Cabang / Wilayah</h3>
                    <small class="text-muted d-block">Cabang dibuat otomatis dari kolom "NAMA CABANG / WILAYAH" saat sinkronisasi data kendaraan.</small>
                    @can('branches.create')
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createModal">
                            <i class="fas fa-plus me-1"></i> Tambah Cabang
                        </button>
                    @endcan
                </div>
            </x-slot>

            <div class="table-responsive">
                <x-datatable id="branch-table" :url="route('master.branches.index')" :columns="[
                    ['data' => 'DT_RowIndex', 'name' => 'id', 'label' => 'No', 'width' => '5%', 'orderable' => true, 'searchable' => false],
                    ['data' => 'code', 'name' => 'code', 'label' => 'Kode Cabang', 'width' => '15%'],
                    ['data' => 'name', 'name' => 'name', 'label' => 'Nama Cabang / Wilayah', 'width' => '30%'],
                    ['data' => 'companies_count', 'name' => 'companies_count', 'label' => 'Jml Perusahaan', 'width' => '12%', 'searchable' => false, 'orderable' => false, 'class' => 'text-end'],
                    ['data' => 'vehicles_count', 'name' => 'vehicles_count', 'label' => 'Jml Kendaraan', 'width' => '12%', 'searchable' => false, 'orderable' => false, 'class' => 'text-end'],
                    ['data' => 'is_active', 'name' => 'is_active', 'label' => 'Status', 'width' => '10%', 'class' => 'text-center'],
                    ['data' => 'action', 'name' => 'action', 'label' => 'Aksi', 'width' => '15%', 'orderable' => false, 'searchable' => false, 'class' => 'text-center']
                ]">
                </x-datatable>
            </div>
        </x-card>
    </div>
</div>

{{-- Create Modal --}}
@can('branches.create')
<x-modal id="createModal" title="Tambah Cabang Baru">
    <form action="{{ route('master.branches.store') }}" method="POST" id="createForm">
        @csrf
        <div class="mb-3">
            <label for="code" class="form-label">Kode Cabang <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="code" name="code" value="{{ old('code') }}" required maxlength="50" placeholder="Contoh: CABANG_MALANG">
        </div>
        <div class="mb-3">
            <label for="name" class="form-label">Nama Cabang <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="name" name="name" value="{{ old('name') }}" required maxlength="255" placeholder="Contoh: CABANG MALANG">
        </div>
        <div class="mb-3">
            <label for="address" class="form-label">Alamat Lengkap</label>
            <textarea class="form-control" id="address" name="address" rows="3">{{ old('address') }}</textarea>
        </div>
        <div class="row mb-3">
            <div class="col-md-6">
                <label for="phone" class="form-label">Nomor Telepon</label>
                <input type="text" class="form-control" id="phone" name="phone" value="{{ old('phone') }}" maxlength="50">
            </div>
            <div class="col-md-6">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" maxlength="255">
            </div>
        </div>
        <div class="mb-3">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" checked>
                <label class="form-check-label" for="is_active">Cabang Aktif</label>
            </div>
            <small class="text-muted d-block mt-1">Cabang tidak aktif tidak akan muncul di pilihan saat generate tagihan.</small>
        </div>

        <x-slot name="footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Cabang</button>
        </x-slot>
    </form>
</x-modal>
@endcan

{{-- Edit Modal Placeholder --}}
@can('branches.edit')
<div id="editModalContainer"></div>
@endcan
@endsection

@push('scripts')
<script>
    // Edit Modal Handler
    function editBranch(branch) {
        let updateUrl = `{{ route('master.branches.update', ':id') }}`.replace(':id', branch.id);
        
        let modalHtml = `
            <x-modal id="editModal" title="Edit Cabang">
                <form action="${updateUrl}" method="POST" id="editForm">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label for="edit_code" class="form-label">Kode Cabang <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_code" name="code" value="${branch.code}" required maxlength="50">
                    </div>
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Nama Cabang <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_name" name="name" value="${branch.name}" required maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label for="edit_address" class="form-label">Alamat Lengkap</label>
                        <textarea class="form-control" id="edit_address" name="address" rows="3">${branch.address || ''}</textarea>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="edit_phone" class="form-label">Nomor Telepon</label>
                            <input type="text" class="form-control" id="edit_phone" name="phone" value="${branch.phone || ''}" maxlength="50">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="edit_email" name="email" value="${branch.email || ''}" maxlength="255">
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="edit_is_active" name="is_active" value="1" ${branch.is_active ? 'checked' : ''}>
                            <label class="form-check-label" for="edit_is_active">Cabang Aktif</label>
                        </div>
                    </div>

                    <div class="modal-footer px-0 pb-0 mt-4">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </x-modal>
        `;

        // Render blade component manual in JS logic workaround.
        // It's better to fetch via ajax if the modal is complex, but this is simple enough.
        // Wait, x-modal won't compile in JS string literal. I must use standard Bootstrap HTML.
        
        let bsModalHtml = `
            <div class="modal fade" id="editModal" data-bs-backdrop="static" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Cabang: ${branch.name}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <form action="${updateUrl}" method="POST" id="editForm">
                                @csrf
                                @method('PUT')
                                <div class="mb-3">
                                    <label class="form-label">Kode Cabang <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="code" value="${branch.code}" required maxlength="50">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Nama Cabang <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="name" value="${branch.name}" required maxlength="255">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Alamat Lengkap</label>
                                    <textarea class="form-control" name="address" rows="3">${branch.address || ''}</textarea>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Nomor Telepon</label>
                                        <input type="text" class="form-control" name="phone" value="${branch.phone || ''}" maxlength="50">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" name="email" value="${branch.email || ''}" maxlength="255">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" ${branch.is_active ? 'checked' : ''}>
                                        <label class="form-check-label">Cabang Aktif</label>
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
