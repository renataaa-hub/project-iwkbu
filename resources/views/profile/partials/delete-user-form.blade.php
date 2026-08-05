<p class="text-muted mb-4">
    Setelah akun Anda dihapus, semua data dan riwayat terkait akan dihapus secara permanen. Sebelum menghapus akun Anda, harap unduh data apa pun yang ingin Anda pertahankan.
</p>

<button type="button" class="btn btn-danger px-4" data-bs-toggle="modal" data-bs-target="#confirmUserDeletionModal">
    Hapus Akun
</button>

<x-modal id="confirmUserDeletionModal" title="Apakah Anda yakin ingin menghapus akun Anda?">
    <form method="post" action="{{ route('profile.destroy') }}">
        @csrf
        @method('delete')

        <p class="text-muted mb-4">
            Setelah akun Anda dihapus, semua sumber daya dan datanya akan dihapus secara permanen. Harap masukkan kata sandi Anda untuk mengonfirmasi bahwa Anda ingin menghapus akun Anda secara permanen.
        </p>

        <div class="form-group mb-3">
            <label for="password" class="sr-only">Password</label>
            <input id="password" name="password" type="password" class="form-control @error('password', 'userDeletion') is-invalid @enderror" placeholder="Password Anda">
            @error('password', 'userDeletion')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <div class="d-flex justify-content-end mt-4">
            <button type="button" class="btn btn-secondary mr-2" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-danger">Hapus Akun Permanen</button>
        </div>
    </form>
</x-modal>

@if($errors->userDeletion->isNotEmpty())
<script>
    document.addEventListener("DOMContentLoaded", function() {
        $('#confirmUserDeletionModal').modal('show');
    });
</script>
@endif
