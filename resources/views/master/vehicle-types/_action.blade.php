<div class="d-flex justify-content-center" style="gap: 10px;">
    @can('vehicle_types.edit')
        <button type="button" class="btn btn-sm btn-info text-white" onclick='editVehicleType(@json($vehicleType))' title="Edit Jenis Kendaraan">
            <i class="fas fa-edit"></i>
        </button>
    @endcan

    @can('vehicle_types.delete')
        <form action="{{ route('master.vehicle-types.destroy', $vehicleType->id) }}" method="POST" id="form-delete-{{ $vehicleType->id }}" class="d-inline">
            @csrf
            @method('DELETE')
            <button type="button" class="btn btn-sm btn-danger" onclick="confirmDelete('form-delete-{{ $vehicleType->id }}', 'Apakah Anda yakin ingin menghapus jenis kendaraan {{ $vehicleType->name }}?')" title="Hapus Jenis Kendaraan">
                <i class="fas fa-trash"></i>
            </button>
        </form>
    @endcan
</div>
