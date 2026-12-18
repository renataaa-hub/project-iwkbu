@extends('layouts.auth')

@section('title', 'Kata Sandi Baru')

@section('content')
<h1>Buat kata sandi baru</h1>
<p class="lead">Setelah disimpan, masuk dengan kata sandi yang baru.</p>

<form method="POST" action="{{ route('password.store') }}" novalidate>
    @csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">

    <div class="field">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autocomplete="username" inputmode="email"
               @error('email') aria-invalid="true" aria-describedby="email-err" @enderror>
        @error('email')<p class="field__error" id="email-err">{{ $message }}</p>@enderror
    </div>

    <div class="field">
        <label for="password">Kata sandi baru</label>
        <input id="password" type="password" name="password" required autofocus autocomplete="new-password"
               aria-describedby="password-hint @error('password') password-err @enderror"
               @error('password') aria-invalid="true" @enderror>
        <p class="field__hint" id="password-hint">Minimal 8 karakter, berisi huruf dan angka.</p>
        @error('password')<p class="field__error" id="password-err">{{ $message }}</p>@enderror
    </div>

    <div class="field">
        <label for="password_confirmation">Ulangi kata sandi baru</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
               @error('password_confirmation') aria-invalid="true" aria-describedby="password-confirmation-err" @enderror>
        @error('password_confirmation')<p class="field__error" id="password-confirmation-err">{{ $message }}</p>@enderror
    </div>

    <button type="submit" class="btn">Simpan kata sandi baru<svg viewBox="0 0 12 12" aria-hidden="true"><path d="M1.5 6h8.5M6.5 2.5 10 6l-3.5 3.5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
</form>
@endsection
