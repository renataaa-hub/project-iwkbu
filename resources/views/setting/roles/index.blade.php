@extends('layouts.app')

@section('title', 'Manajemen Role')
@section('page-title', 'Manajemen Role')

@section('breadcrumb')
    <li class="breadcrumb-item active">Pengaturan</li>
    <li class="breadcrumb-item active">Role</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <x-card>
            <x-slot name="header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title fw-semibold">Daftar Role & Permission</h3>
                    <small class="text-muted">Role tetap: Super Admin, Admin, Pimpinan, Finance, dan Petugas. Hanya permission yang dapat diubah.</small>
                </div>
            </x-slot>

            <div class="table-responsive">
                <x-datatable id="role-table" :url="route('setting.roles.index')" :columns="[
                    ['data' => 'DT_RowIndex', 'name' => 'id', 'label' => 'No', 'width' => '5%', 'orderable' => true, 'searchable' => false],
                    ['data' => 'name', 'name' => 'name', 'label' => 'Nama Role', 'width' => '40%'],
                    ['data' => 'users_count', 'name' => 'users_count', 'label' => 'Jumlah User', 'width' => '30%', 'searchable' => false],
                    ['data' => 'action', 'name' => 'action', 'label' => 'Aksi', 'width' => '25%', 'orderable' => false, 'searchable' => false, 'class' => 'text-center']
                ]">
                </x-datatable>
            </div>
        </x-card>
    </div>
</div>


{{-- Edit Modal Placeholder --}}
@can('roles.edit')
<div id="editModalContainer"></div>
@endcan
@endsection

@push('scripts')
<script>
    // Handle Check All in groups for Create Modal
    $(document).on('change', '.group-checkbox', function() {
        let isChecked = $(this).is(':checked');
        let groupId = $(this).attr('id').replace('group_', '');
        $(`.group-item-${groupId}`).prop('checked', isChecked);
    });

    $(document).on('change', '.permission-checkbox', function() {
        let groupClass = Array.from(this.classList).find(c => c.startsWith('group-item-'));
        if (groupClass) {
            let groupId = groupClass.replace('group-item-', '');
            let allChecked = $(`.group-item-${groupId}`).length === $(`.group-item-${groupId}:checked`).length;
            $(`#group_${groupId}`).prop('checked', allChecked);
        }
    });

    function editRole(role, rolePermissions) {
        let updateUrl = `{{ route('setting.roles.update', ':id') }}`.replace(':id', role.id);
        
        let permissionsHtml = '';
        @foreach($groupedPermissions as $group => $permissions)
        {
            // Blok sendiri per grup: tanpa ini `let` yang sama dideklarasikan berulang dan seluruh skrip gagal
            let groupItems = '';
            let groupAllChecked = true;
            
            @foreach($permissions as $permission)
            {
                let isChecked = rolePermissions.includes("{{ $permission->name }}");
                if(!isChecked) groupAllChecked = false;
                
                groupItems += `
                    <div class="form-check mb-1">
                        <input class="form-check-input permission-checkbox-edit group-item-edit-{{ $group }}" type="checkbox" name="permissions[]" value="{{ $permission->name }}" id="edit_perm_{{ $permission->id }}" ${isChecked ? 'checked' : ''}>
                        <label class="form-check-label" for="edit_perm_{{ $permission->id }}">
                            {{ explode('.', $permission->name)[1] ?? $permission->name }}
                        </label>
                    </div>
                `;
            }
            @endforeach
            
            permissionsHtml += `
                <div class="col-md-3 mb-4">
                    <div class="card shadow-none border h-100">
                        <div class="card-header bg-light py-2">
                            <div class="form-check">
                                <input class="form-check-input group-checkbox-edit" type="checkbox" id="edit_group_{{ $group }}" ${groupAllChecked ? 'checked' : ''}>
                                <label class="form-check-label fw-bold" for="edit_group_{{ $group }}">
                                    {{ ucfirst($group) }}
                                </label>
                            </div>
                        </div>
                        <div class="card-body py-2">
                            ${groupItems}
                        </div>
                    </div>
                </div>
            `;
        }
        @endforeach

        let bsModalHtml = `
            <div class="modal fade" id="editModal" data-bs-backdrop="static" tabindex="-1">
                <div class="modal-dialog modal-xl">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Permission Role: ${role.label}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <form action="${updateUrl}" method="POST" id="editForm">
                                @csrf
                                @method('PUT')
                                <div class="mb-3">
                                    <label class="form-label">Nama Role</label>
                                    <input type="text" class="form-control" value="${role.label}" readonly>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Permissions</label>
                                    <div class="row">
                                        ${permissionsHtml}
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

        // Bind events for edit modal
        $('.group-checkbox-edit').on('change', function() {
            let isChecked = $(this).is(':checked');
            let groupId = $(this).attr('id').replace('edit_group_', '');
            $(`.group-item-edit-${groupId}`).prop('checked', isChecked);
        });

        $('.permission-checkbox-edit').on('change', function() {
            let groupClass = Array.from(this.classList).find(c => c.startsWith('group-item-edit-'));
            if (groupClass) {
                let groupId = groupClass.replace('group-item-edit-', '');
                let allChecked = $(`.group-item-edit-${groupId}`).length === $(`.group-item-edit-${groupId}:checked`).length;
                $(`#edit_group_${groupId}`).prop('checked', allChecked);
            }
        });

        $('#editModal').modal('show');
    }
</script>
@endpush
