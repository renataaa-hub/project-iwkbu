@php
    // Admin tidak boleh mengubah akun Super Admin (mencegah ambil alih lewat ganti password)
    $protected = $user->hasRole(\App\Enums\UserRole::SUPER_ADMIN->value) && !auth()->user()->can('users.assign-role');
    $isSelf = auth()->id() === $user->id;
@endphp
<div class="d-flex justify-content-center" style="gap: 6px;">
    @can('users.edit')
        @if(!$user->is_active && !$isSelf && !$protected)
            <form action="{{ route('setting.users.activate', $user) }}" method="POST" id="form-activate-{{ $user->id }}" class="d-inline">
                @csrf
                @method('PATCH')
                <button type="button" class="btn btn-sm btn-success btn-activate-user text-nowrap" data-form="form-activate-{{ $user->id }}" data-name="{{ $user->name }}" title="Aktifkan Akun">
                    <i class="fas fa-user-check"></i>
                </button>
            </form>
        @endif

        @if(!$isSelf && !$protected)
            <button type="button" class="btn btn-sm btn-info text-white btn-edit-user" title="Edit User"
                data-user="{{ json_encode(['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'branch_id' => $user->branch_id, 'is_active' => $user->is_active, 'roles' => $user->roles->pluck('name')]) }}">
                <i class="fas fa-edit"></i>
            </button>
        @else
            <button type="button" class="btn btn-sm btn-secondary" disabled title="{{ $isSelf ? 'Ubah akun sendiri lewat menu Profil' : 'Akun Super Admin hanya dapat diubah Super Admin' }}">
                <i class="fas fa-edit"></i>
            </button>
        @endif
    @endcan

    @can('users.delete')
        @if(!$isSelf && !$protected)
        <form action="{{ route('setting.users.destroy', $user->id) }}" method="POST" id="form-delete-{{ $user->id }}" class="d-inline">
            @csrf
            @method('DELETE')
            <button type="button" class="btn btn-sm btn-danger btn-delete-user" data-form="form-delete-{{ $user->id }}" data-name="{{ $user->name }}" title="Hapus User">
                <i class="fas fa-trash"></i>
            </button>
        </form>
        @endif
    @endcan
</div>
