@extends('layouts.auth')

@section('title', 'Daftar Akun')

@section('content')
<h1>Daftar sebagai petugas</h1>
<p class="lead">Akun baru berperan Petugas dan bisa dipakai setelah diaktifkan Super Admin.</p>

<form method="POST" action="{{ route('register') }}" novalidate>
    @csrf

    {{-- Honeypot: diisi bot, dibiarkan kosong oleh manusia --}}
    <div class="hp" aria-hidden="true">
        <input type="text" name="website" tabindex="-1" autocomplete="off">
    </div>

    <div class="field">
        <label for="name">Nama lengkap</label>
        <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="100" autofocus autocomplete="name"
               @error('name') aria-invalid="true" aria-describedby="name-err" @enderror>
        @error('name')<p class="field__error" id="name-err">{{ $message }}</p>@enderror
    </div>

    <div class="field">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="username" inputmode="email"
               @error('email') aria-invalid="true" aria-describedby="email-err" @enderror>
        @error('email')<p class="field__error" id="email-err">{{ $message }}</p>@enderror
    </div>

    <div class="field">
        <label for="branch_id">Asal loket atau cabang</label>
        <select id="branch_id" name="branch_id" required
                @error('branch_id') aria-invalid="true" aria-describedby="branch-err" @enderror>
            <option value="">Pilih loket atau cabang</option>
            @foreach($branches as $branch)
                <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>{{ $branch->name }}</option>
            @endforeach
        </select>
        @error('branch_id')<p class="field__error" id="branch-err">{{ $message }}</p>@enderror
    </div>

    <div class="field">
        <label for="password">Kata sandi</label>
        <input id="password" type="password" name="password" required autocomplete="new-password"
               aria-describedby="password-hint @error('password') password-err @enderror"
               @error('password') aria-invalid="true" @enderror>
        <p class="field__hint" id="password-hint">Minimal 8 karakter, berisi huruf dan angka.</p>
        @error('password')<p class="field__error" id="password-err">{{ $message }}</p>@enderror
    </div>

    <div class="field">
        <label for="password_confirmation">Ulangi kata sandi</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
    </div>

    <button type="submit" class="btn">Daftar sebagai petugas<svg viewBox="0 0 12 12" aria-hidden="true"><path d="M1.5 6h8.5M6.5 2.5 10 6l-3.5 3.5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></button>

    <p class="alt">Sudah punya akun? <a href="{{ route('login') }}">Masuk ke aplikasi</a></p>
</form>
@endsection
