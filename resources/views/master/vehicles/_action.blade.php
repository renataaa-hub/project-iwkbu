<div class="d-flex justify-content-center" style="gap: 10px;">
    @can('vehicles.edit')
        <button type="button" class="btn btn-sm btn-info text-white" onclick='editVehicle(@json($vehicle))' title="Edit Kendaraan">
            <i class="fas fa-edit"></i>
        </button>
    @endcan

    @can('vehicles.delete')
        <form action="{{ route('master.vehicles.destroy', $vehicle->id) }}" method="POST" id="form-delete-{{ $vehicle->id }}" class="d-inline">
            @csrf
            @method('DELETE')
            <button type="button" class="btn btn-sm btn-danger" onclick="confirmDelete('form-delete-{{ $vehicle->id }}', 'Apakah Anda yakin ingin menghapus kendaraan {{ $vehicle->plate_number }}?')" title="Hapus Kendaraan">
                <i class="fas fa-trash"></i>
            </button>
        </form>
    @endcan
</div>
