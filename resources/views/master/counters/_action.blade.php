<div class="d-flex justify-content-center gap-1">
    @can('counters.edit')
        <button type="button" class="btn btn-sm btn-info text-white" onclick="editCounter({{ $counter->toJson() }})" title="Edit Loket">
            <i class="fas fa-edit"></i>
        </button>
    @endcan

    @can('counters.delete')
        <form action="{{ route('master.counters.destroy', $counter->id) }}" method="POST" id="form-delete-{{ $counter->id }}" class="d-inline">
            @csrf
            @method('DELETE')
            <button type="button" class="btn btn-sm btn-danger" onclick="confirmDelete('form-delete-{{ $counter->id }}', 'Apakah Anda yakin ingin menghapus loket {{ $counter->name }}?')" title="Hapus Loket">
                <i class="fas fa-trash"></i>
            </button>
        </form>
    @endcan
</div>
