@can('documents.upload')
<x-modal id="uploadModal" title="Upload Data Kendaraan (Excel)" size="modal-lg">
    <form action="{{ route('master.documents.store') }}" method="POST" enctype="multipart/form-data" id="uploadForm">
        @csrf
        <div class="mb-3">
            <label for="file" class="form-label">Pilih File Excel <span class="text-danger">*</span></label>
            <input type="file" class="form-control" id="file" name="file" accept=".xlsx, .xls" required>
            <div class="form-text mt-2">
                <strong>Catatan Penting:</strong>
                <ul class="mb-0 text-muted ps-3">
                    <li>Format file harus <code>.xlsx</code> atau <code>.xls</code></li>
                    <li>Ukuran maksimal file adalah <strong>10MB</strong></li>
                    <li>Nama sheet yang berisi data harus bernama <strong>Data Kendaraan</strong></li>
                    <li>Pastikan baris pertama (header) sesuai dengan format (NO, NOMOR POLISI, STATUS KENDARAAN, dst)</li>
                </ul>
            </div>
        </div>

        <x-slot name="footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" form="uploadForm" class="btn btn-primary" id="btnUpload">
                <i class="fas fa-upload me-1"></i> Mulai Upload
            </button>
        </x-slot>
    </form>
</x-modal>

@push('scripts')
<script>
    $('#uploadForm').on('submit', function() {
        let btn = $('#btnUpload');
        btn.prop('disabled', true);
        btn.html('<i class="fas fa-spinner fa-spin me-1"></i> Sedang Mengunggah...');
    });
</script>
@endpush
@endcan
