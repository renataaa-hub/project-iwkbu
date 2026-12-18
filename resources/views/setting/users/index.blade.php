@extends('layouts.app')

@php
    // Role hanya bisa ditentukan Super Admin; user lain yang membuat akun otomatis menjadi Petugas
    $canAssignRole = auth()->user()->can('users.assign-role');
@endphp

@section('title', 'Manajemen User')
@section('page-title', 'Manajemen User')

@section('breadcrumb')
    <li class="breadcrumb-item active">Pengaturan</li>
    <li class="breadcrumb-item active">User</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        @if($pendingCount > 0)
            <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
                <span><i class="fas fa-user-clock me-1"></i> <strong>{{ $pendingCount }}</strong> akun hasil pendaftaran menunggu aktivasi.</span>
                @if(!$onlyPending)
                    <a href="{{ route('setting.users.index', ['status' => 'pending']) }}" class="btn btn-sm btn-warning">Tampilkan</a>
                @endif
            </div>
        @endif

        <x-card>
            <x-slot name="header">
                <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                    <h3 class="card-title fw-semibold">
                        {{ $onlyPending ? 'Akun Menunggu Aktivasi' : 'Daftar User Sistem' }}
                        @if($onlyPending)
                            <a href="{{ route('setting.users.index') }}" class="fs-sm fw-normal ms-2">Tampilkan semua</a>
                        @endif
                    </h3>
                    @can('users.create')
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createModal">
                            <i class="fas fa-plus me-1"></i> Tambah User
                        </button>
                    @endcan
                </div>
            </x-slot>

            <div class="table-responsive">
                <x-datatable id="user-table" :url="route('setting.users.index', $onlyPending ? ['status' => 'pending'] : [])" :columns="[
                    ['data' => 'DT_RowIndex', 'name' => 'id', 'label' => 'No', 'width' => '5%', 'orderable' => true, 'searchable' => false],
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
                <input type="password" class="form-control" id="password" name="password" required minlength="8" autocomplete="new-password">
                <div class="form-text">Minimal 8 karakter, berisi huruf dan angka.</div>
            </div>
            <div class="col-md-6 mb-3">
                <label for="password_confirmation" class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password">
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
                @if($canAssignRole)
                    <select class="form-select" id="roles" name="roles[]" required>
                        <option value="">-- Pilih Role --</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->name }}" {{ (is_array(old('roles')) && in_array($role->name, old('roles'))) ? 'selected' : '' }}>{{ \App\Enums\UserRole::labelFor($role->name) }}</option>
                        @endforeach
                    </select>
                @else
                    <input type="text" class="form-control" value="Petugas" disabled>
                    <div class="form-text">Role hanya dapat diubah oleh Super Admin.</div>
                @endif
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

{{-- Edit Modal: diisi lewat JS dengan .val()/.text() agar data user tidak pernah dirender sebagai HTML --}}
@can('users.edit')
<x-modal id="editModal" title="Edit User" size="modal-lg">
    <form action="" method="POST" id="editForm">
        @csrf
        @method('PUT')
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label" for="edit_name">Nama Lengkap <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="edit_name" name="name" required maxlength="255">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label" for="edit_email">Email <span class="text-danger">*</span></label>
                <input type="email" class="form-control" id="edit_email" name="email" required maxlength="255">
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label" for="edit_password">Password Baru</label>
                <input type="password" class="form-control" id="edit_password" name="password" minlength="8" autocomplete="new-password" placeholder="Kosongkan jika tidak diubah">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label" for="edit_password_confirmation">Konfirmasi Password Baru</label>
                <input type="password" class="form-control" id="edit_password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password" placeholder="Ulangi password baru">
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label" for="edit_branch_id">Cabang</label>
                <select class="form-select" id="edit_branch_id" name="branch_id">
                    <option value="">Pusat (Semua Cabang)</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label" for="edit_roles">Role Akses</label>
                @if($canAssignRole)
                    <select class="form-select" id="edit_roles" name="roles[]" required>
                        @foreach($roles as $role)
                            <option value="{{ $role->name }}">{{ \App\Enums\UserRole::labelFor($role->name) }}</option>
                        @endforeach
                    </select>
                @else
                    <input type="text" class="form-control" id="edit_roles_label" disabled>
                    <div class="form-text">Role hanya dapat diubah oleh Super Admin.</div>
                @endif
            </div>
        </div>
        <div class="mb-3">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="edit_is_active" name="is_active" value="1">
                <label class="form-check-label" for="edit_is_active">User Aktif</label>
            </div>
        </div>

        <x-slot name="footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" form="editForm" class="btn btn-primary">Simpan Perubahan</button>
        </x-slot>
    </form>
</x-modal>
@endcan
@endsection

@push('scripts')
<script>
    const roleLabels = @json(collect(\App\Enums\UserRole::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()]));

    $(document).on('click', '.btn-edit-user', function () {
        const user = $(this).data('user');
        $('#editModalLabel').text('Edit User: ' + user.name);
        $('#editForm').attr('action', @json(route('setting.users.update', ':id')).replace(':id', user.id));
        $('#edit_name').val(user.name);
        $('#edit_email').val(user.email);
        $('#edit_password, #edit_password_confirmation').val('');
        $('#edit_branch_id').val(user.branch_id ?? '');
        $('#edit_roles').val(user.roles[0] ?? 'petugas');
        $('#edit_roles_label').val(user.roles.map(r => roleLabels[r] ?? r).join(', '));
        $('#edit_is_active').prop('checked', !!user.is_active);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('editModal')).show();
    });

    $(document).on('click', '.btn-delete-user', function () {
        confirmDelete(this.dataset.form, 'Apakah Anda yakin ingin menghapus user ' + this.dataset.name + '?');
    });

    $(document).on('click', '.btn-activate-user', function () {
        const form = this.dataset.form;
        Swal.fire({
            title: 'Aktifkan akun?',
            text: this.dataset.name + ' akan bisa login sebagai Petugas.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, aktifkan',
            cancelButtonText: 'Batal',
        }).then(result => { if (result.isConfirmed) document.getElementById(form).submit(); });
    });
</script>
@endpush
