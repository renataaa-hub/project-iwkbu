@extends('layouts.app')

@section('title', 'Master Loket')
@section('page-title', 'Master Loket')

@section('breadcrumb')
    <li class="breadcrumb-item active">Master Data</li>
    <li class="breadcrumb-item active">Loket</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <x-card>
            <x-slot name="header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title fw-semibold">Daftar Loket Cabang</h3>
                    @can('counters.create')
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createModal">
                            <i class="fas fa-plus me-1"></i> Tambah Loket
                        </button>
                    @endcan
                </div>
            </x-slot>

            <div class="table-responsive">
                <x-datatable id="counter-table" :url="route('master.counters.index')" :columns="[
                    ['data' => 'DT_RowIndex', 'name' => 'id', 'label' => 'No', 'width' => '5%', 'orderable' => false, 'searchable' => false],
                    ['data' => 'branch_name', 'name' => 'branch.name', 'label' => 'Cabang', 'width' => '20%'],
                    ['data' => 'code', 'name' => 'code', 'label' => 'Kode Loket', 'width' => '15%'],
                    ['data' => 'name', 'name' => 'name', 'label' => 'Nama Loket', 'width' => '25%'],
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
@can('counters.create')
<x-modal id="createModal" title="Tambah Loket Baru">
    <form action="{{ route('master.counters.store') }}" method="POST" id="createForm">
        @csrf
        <div class="mb-3">
            <label for="branch_id" class="form-label">Cabang <span class="text-danger">*</span></label>
            <select class="form-select" id="branch_id" name="branch_id" required>
                <option value="">-- Pilih Cabang --</option>
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-3">
            <label for="code" class="form-label">Kode Loket <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="code" name="code" value="{{ old('code') }}" required maxlength="50" placeholder="Contoh: C01-01">
        </div>
        <div class="mb-3">
            <label for="name" class="form-label">Nama Loket <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="name" name="name" value="{{ old('name') }}" required maxlength="255" placeholder="Contoh: Loket A Jakarta">
        </div>
        <div class="mb-3">
            <label for="address" class="form-label">Alamat Lengkap <span class="text-danger">*</span></label>
            <textarea class="form-control" id="address" name="address" rows="3" required>{{ old('address') }}</textarea>
        </div>
        <div class="mb-3">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" checked>
                <label class="form-check-label" for="is_active">Loket Aktif</label>
            </div>
        </div>

        <x-slot name="footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Loket</button>
        </x-slot>
    </form>
</x-modal>
@endcan

{{-- Edit Modal Placeholder --}}
@can('counters.edit')
<div id="editModalContainer"></div>
@endcan
@endsection

@push('scripts')
<script>
    function editCounter(counter) {
        let updateUrl = `{{ route('master.counters.update', ':id') }}`.replace(':id', counter.id);
        
        let branchOptions = '';
        @foreach($branches as $branch)
            branchOptions += `<option value="{{ $branch->id }}" ${counter.branch_id == {{ $branch->id }} ? 'selected' : ''}>{{ $branch->name }}</option>`;
        @endforeach

        let bsModalHtml = \`
            <div class="modal fade" id="editModal" data-bs-backdrop="static" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Loket: \${counter.name}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <form action="\${updateUrl}" method="POST" id="editForm">
                                @csrf
                                @method('PUT')
                                <div class="mb-3">
                                    <label class="form-label">Cabang <span class="text-danger">*</span></label>
                                    <select class="form-select" name="branch_id" required>
                                        <option value="">-- Pilih Cabang --</option>
                                        \${branchOptions}
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Kode Loket <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="code" value="\${counter.code}" required maxlength="50">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Nama Loket <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="name" value="\${counter.name}" required maxlength="255">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Alamat Lengkap <span class="text-danger">*</span></label>
                                    <textarea class="form-control" name="address" rows="3" required>\${counter.address}</textarea>
                                </div>
                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" \${counter.is_active ? 'checked' : ''}>
                                        <label class="form-check-label">Loket Aktif</label>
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
