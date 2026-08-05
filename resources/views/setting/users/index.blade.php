@extends('layouts.app')

@section('title', 'Manajemen User')
@section('page-title', 'Manajemen User')

@section('breadcrumb')
    <li class="breadcrumb-item active">Pengaturan</li>
    <li class="breadcrumb-item active">User</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <x-card>
            <x-slot name="header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title fw-semibold">Daftar User Sistem</h3>
                    @can('users.create')
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createModal">
                            <i class="fas fa-plus me-1"></i> Tambah User
                        </button>
                    @endcan
                </div>
            </x-slot>

            <div class="table-responsive">
                <x-datatable id="user-table" :url="route('setting.users.index')" :columns="[
                    ['data' => 'DT_RowIndex', 'name' => 'id', 'label' => 'No', 'width' => '5%', 'orderable' => false, 'searchable' => false],
                    ['data' => 'name', 'name' => 'name', 'label' => 'Nama', 'width' => '20%'],
                    ['data' => 'email', 'name' => 'email', 'label' => 'Email', 'width' => '20%'],
                    ['data' => 'branch_name', 'name' => 'branch.name', 'label' => 'Cabang', 'width' => '15%'],
                    ['data' => 'role_name', 'name' => 'roles.name', 'label' => 'Role', 'width' => '15%', 'searchable' => false, 'orderable' => false],
                    ['data' => 'is_active', 'name' => 'is_active', 'label' => 'Status', 'width' => '10%', 'class' => 'text-center'],
                    ['data' => 'action', 'name' => 'action', 'label' => 'Aksi', 'width' => '15%', 'orderable' => false, 'searchable' => false, 'class' => 'text-center']
                ]">
                </x-datatable>
            </div>
        </x-card>
    </div>
</div>

{{-- Create Modal --}}
@can('users.create')
<x-modal id="createModal" title="Tambah User Baru" size="modal-lg">
    <form action="{{ route('setting.users.store') }}" method="POST" id="createForm">
        @csrf
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="name" name="name" value="{{ old('name') }}" required maxlength="255">
            </div>
            <div class="col-md-6 mb-3">
                <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" required maxlength="255">
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                <input type="password" class="form-control" id="password" name="password" required minlength="8">
            </div>
            <div class="col-md-6 mb-3">
                <label for="password_confirmation" class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required minlength="8">
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="branch_id" class="form-label">Cabang</label>
                <select class="form-select" id="branch_id" name="branch_id">
                    <option value="">Pusat (Semua Cabang)</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label for="roles" class="form-label">Role <span class="text-danger">*</span></label>
                <select class="form-select" id="roles" name="roles[]" required>
                    <option value="">-- Pilih Role --</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->name }}" {{ (is_array(old('roles')) && in_array($role->name, old('roles'))) ? 'selected' : '' }}>{{ ucfirst(str_replace('-', ' ', $role->name)) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mb-3">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" checked>
                <label class="form-check-label" for="is_active">User Aktif</label>
            </div>
        </div>

        <x-slot name="footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" form="createForm" class="btn btn-primary">Simpan User</button>
        </x-slot>
    </form>
</x-modal>
@endcan

{{-- Edit Modal Placeholder --}}
@can('users.edit')
<div id="editModalContainer"></div>
@endcan
@endsection

@push('scripts')
<script>
    function editUser(user, userRoles) {
        let updateUrl = `{{ route('setting.users.update', ':id') }}`.replace(':id', user.id);
        
        let branchOptions = '<option value="">Pusat (Semua Cabang)</option>';
        @foreach($branches as $branch)
            branchOptions += `<option value="{{ $branch->id }}" ${user.branch_id == {{ $branch->id }} ? 'selected' : ''}>{{ $branch->name }}</option>`;
        @endforeach

        let roleOptions = '<option value="">-- Pilih Role --</option>';
        @foreach($roles as $role)
            roleOptions += `<option value="{{ $role->name }}" ${userRoles.includes("{{ $role->name }}") ? 'selected' : ''}>{{ ucfirst(str_replace('-', ' ', $role->name)) }}</option>`;
        @endforeach

        let bsModalHtml = \`
            <div class="modal fade" id="editModal" data-bs-backdrop="static" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit User: \${user.name}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <form action="\${updateUrl}" method="POST" id="editForm">
                                @csrf
                                @method('PUT')
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="name" value="\${user.name}" required maxlength="255">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control" name="email" value="\${user.email}" required maxlength="255">
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Password Baru (Opsional)</label>
                                        <input type="password" class="form-control" name="password" minlength="8" placeholder="Isi jika ingin diubah">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Konfirmasi Password Baru</label>
                                        <input type="password" class="form-control" name="password_confirmation" minlength="8" placeholder="Ulangi password baru">
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Cabang</label>
                                        <select class="form-select" name="branch_id">
                                            \${branchOptions}
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Role <span class="text-danger">*</span></label>
                                        <select class="form-select" name="roles[]" required>
                                            \${roleOptions}
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" \${user.is_active ? 'checked' : ''}>
                                        <label class="form-check-label">User Aktif</label>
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
