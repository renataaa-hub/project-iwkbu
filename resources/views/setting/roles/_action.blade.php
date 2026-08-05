<div class="d-flex justify-content-center gap-1">
    @can('roles.edit')
        @if($role->name !== 'super-admin' || auth()->user()->hasRole('super-admin'))
        <button type="button" class="btn btn-sm btn-info text-white" onclick="editRole({{ $role->toJson() }}, {{ json_encode($role->permissions->pluck('name')->toArray()) }})" title="Edit Role">
            <i class="fas fa-edit"></i>
        </button>
        @endif
    @endcan

    @can('roles.delete')
        @if($role->name !== 'super-admin')
        <form action="{{ route('setting.roles.destroy', $role->id) }}" method="POST" id="form-delete-{{ $role->id }}" class="d-inline">
            @csrf
            @method('DELETE')
            <button type="button" class="btn btn-sm btn-danger" onclick="confirmDelete('form-delete-{{ $role->id }}', 'Apakah Anda yakin ingin menghapus role {{ $role->name }}?')" title="Hapus Role">
                <i class="fas fa-trash"></i>
            </button>
        </form>
        @endif
    @endcan
</div>
