<form action="{{ route('master.documents.destroy', $document->id) }}" method="POST" id="delete-form-{{ $document->id }}" class="d-inline">
    @csrf
    @method('DELETE')
</form>

<div class="btn-group">
    @can('documents.view')
    <a href="{{ route('master.documents.show', $document->id) }}" class="btn btn-sm btn-info" title="Lihat Data">
        <i class="fas fa-eye"></i>
    </a>
    @endcan
    
    @can('documents.view')
    <a href="{{ route('master.documents.download', $document->id) }}" class="btn btn-sm btn-success" title="Download Excel">
        <i class="fas fa-download"></i>
    </a>
    @endcan

    @can('documents.delete')
    <button type="button" class="btn btn-sm btn-danger" onclick="confirmDelete('delete-form-{{ $document->id }}')" title="Hapus">
        <i class="fas fa-trash"></i>
    </button>
    @endcan
</div>
