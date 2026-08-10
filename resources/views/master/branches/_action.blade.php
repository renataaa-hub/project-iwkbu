<div class="d-flex justify-content-center" style="gap: 10px;">
    @can('branches.edit')
        <button type="button" class="btn btn-sm btn-info text-white" onclick='editBranch(@json($branch))' title="Edit Cabang">
            <i class="fas fa-edit"></i>
        </button>
    @endcan

    @can('branches.delete')
        <form action="{{ route('master.branches.destroy', $branch->id) }}" method="POST" id="form-delete-{{ $branch->id }}" class="d-inline">
            @csrf
            @method('DELETE')
            <button type="button" class="btn btn-sm btn-danger" onclick="confirmDelete('form-delete-{{ $branch->id }}', 'Apakah Anda yakin ingin menghapus cabang {{ $branch->name }}?')" title="Hapus Cabang">
                <i class="fas fa-trash"></i>
            </button>
        </form>
    @endcan
</div>
