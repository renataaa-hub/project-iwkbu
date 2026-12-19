@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
<h1>Masuk ke aplikasi</h1>
<p class="lead">Gunakan email dan kata sandi akun IWKBU Anda.</p>

@if (session('status'))
    <p class="notice" role="status">{{ session('status') }}</p>
@endif

<form method="POST" action="{{ route('login') }}" novalidate>
    @csrf

    <div class="field">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" inputmode="email"
               @error('email') aria-invalid="true" aria-describedby="email-err" @enderror>
        @error('email')<p class="field__error" id="email-err">{{ $message }}</p>@enderror
    </div>

    <div class="field">
        <label for="password">Kata sandi</label>
        <input id="password" type="password" name="password" required autocomplete="current-password"
               @error('password') aria-invalid="true" aria-describedby="password-err" @enderror>
        @error('password')<p class="field__error" id="password-err">{{ $message }}</p>@enderror
    </div>

    <div class="forgot">
        <label class="check" for="remember">
            <input type="checkbox" id="remember" name="remember"> Ingat saya
        </label>
        @if (Route::has('password.request'))
            <a href="{{ route('password.request') }}">Lupa kata sandi?</a>
        @endif
    </div>

    <button type="submit" class="btn">Masuk ke aplikasi<svg viewBox="0 0 12 12" aria-hidden="true"><path d="M1.5 6h8.5M6.5 2.5 10 6l-3.5 3.5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></button>

    @if (Route::has('register'))
        <p class="alt">Petugas baru? <a href="{{ route('register') }}">Daftar sebagai petugas</a></p>
    @endif
</form>
@endsection
