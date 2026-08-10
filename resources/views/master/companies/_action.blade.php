<div class="d-flex justify-content-center" style="gap: 10px;">
    @can('companies.edit')
        <button type="button" class="btn btn-sm btn-info text-white" onclick='editCompany(@json($company))' title="Edit Perusahaan">
            <i class="fas fa-edit"></i>
        </button>
    @endcan

    @can('companies.delete')
        <form action="{{ route('master.companies.destroy', $company->id) }}" method="POST" id="form-delete-{{ $company->id }}" class="d-inline">
            @csrf
            @method('DELETE')
            <button type="button" class="btn btn-sm btn-danger" onclick="confirmDelete('form-delete-{{ $company->id }}', 'Apakah Anda yakin ingin menghapus perusahaan {{ $company->name }}?')" title="Hapus Perusahaan">
                <i class="fas fa-trash"></i>
            </button>
        </form>
    @endcan
</div>
