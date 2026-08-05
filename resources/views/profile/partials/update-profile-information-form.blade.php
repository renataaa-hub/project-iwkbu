<p class="text-muted mb-4">
    Perbarui informasi profil dan alamat email akun Anda.
</p>

<form id="send-verification" method="post" action="{{ route('verification.send') }}">
    @csrf
</form>

<form method="post" action="{{ route('profile.update') }}">
    @csrf
    @method('patch')

    <div class="form-group mb-3">
        <label for="name">Nama Lengkap</label>
        <input id="name" name="name" type="text" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required autofocus autocomplete="name">
        @error('name')
            <span class="invalid-feedback" role="alert">
                <strong>{{ $message }}</strong>
            </span>
        @enderror
    </div>

    <div class="form-group mb-4">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required autocomplete="username">
        @error('email')
            <span class="invalid-feedback" role="alert">
                <strong>{{ $message }}</strong>
            </span>
        @enderror

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <div class="mt-2">
                <p class="text-sm text-warning mb-1">
                    Alamat email Anda belum diverifikasi.
                    <button form="send-verification" class="btn btn-link p-0 m-0 align-baseline text-sm">
                        Klik di sini untuk mengirim ulang email verifikasi.
                    </button>
                </p>

                @if (session('status') === 'verification-link-sent')
                    <p class="text-sm text-success">
                        Tautan verifikasi baru telah dikirimkan ke alamat email Anda.
                    </p>
                @endif
            </div>
        @endif
    </div>

    <div class="d-flex align-items-center">
        <button type="submit" class="btn btn-primary px-4">Simpan Perubahan</button>

        @if (session('status') === 'profile-updated')
            <span class="text-success ml-3 fade-out" style="animation: fadeOut 2s forwards;">
                <i class="fas fa-check-circle mr-1"></i> Tersimpan
            </span>
            <style>
                @keyframes fadeOut {
                    0% { opacity: 1; }
                    80% { opacity: 1; }
                    100% { opacity: 0; }
                }
            </style>
        @endif
    </div>
</form>
