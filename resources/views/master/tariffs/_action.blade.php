<div class="d-flex justify-content-center gap-1">
    @can('tariffs.edit')
        <button type="button" class="btn btn-sm btn-info text-white" onclick="editTariff({{ $tariff->toJson() }})" title="Edit Tarif">
            <i class="fas fa-edit"></i>
        </button>
    @endcan

    @can('tariffs.delete')
        <form action="{{ route('master.tariffs.destroy', $tariff->id) }}" method="POST" id="form-delete-{{ $tariff->id }}" class="d-inline">
            @csrf
            @method('DELETE')
            <button type="button" class="btn btn-sm btn-danger" onclick="confirmDelete('form-delete-{{ $tariff->id }}', 'Apakah Anda yakin ingin menghapus tarif {{ $tariff->code }}?')" title="Hapus Tarif">
                <i class="fas fa-trash"></i>
            </button>
        </form>
    @endcan
</div>
