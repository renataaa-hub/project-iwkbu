<div class="d-flex justify-content-center gap-1">
    @can('users.edit')
        @if(auth()->id() !== $user->id)
        <button type="button" class="btn btn-sm btn-info text-white" onclick="editUser({{ $user->toJson() }}, {{ json_encode($user->roles->pluck('name')->toArray()) }})" title="Edit User">
            <i class="fas fa-edit"></i>
        </button>
        @else
        <button type="button" class="btn btn-sm btn-secondary" disabled title="Tidak bisa edit akun sendiri dari sini">
            <i class="fas fa-edit"></i>
        </button>
        @endif
    @endcan

    @can('users.delete')
        @if(auth()->id() !== $user->id)
        <form action="{{ route('setting.users.destroy', $user->id) }}" method="POST" id="form-delete-{{ $user->id }}" class="d-inline">
            @csrf
            @method('DELETE')
            <button type="button" class="btn btn-sm btn-danger" onclick="confirmDelete('form-delete-{{ $user->id }}', 'Apakah Anda yakin ingin menghapus user {{ $user->name }}?')" title="Hapus User">
                <i class="fas fa-trash"></i>
            </button>
        </form>
        @endif
    @endcan
</div>
