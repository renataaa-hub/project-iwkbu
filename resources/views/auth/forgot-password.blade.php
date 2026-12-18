@extends('layouts.auth')

@section('title', 'Lupa Kata Sandi')

@section('content')
<h1>Atur ulang kata sandi</h1>
<p class="lead">Tulis email akun Anda. Kami kirim tautan untuk membuat kata sandi baru.</p>

@if (session('status'))
    <p class="notice" role="status">{{ session('status') }}</p>
@endif

<form method="POST" action="{{ route('password.email') }}" novalidate>
    @csrf

    <div class="field">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" inputmode="email"
               @error('email') aria-invalid="true" aria-describedby="email-err" @enderror>
        @error('email')<p class="field__error" id="email-err">{{ $message }}</p>@enderror
    </div>

    <button type="submit" class="btn">Kirim tautan atur ulang<svg viewBox="0 0 12 12" aria-hidden="true"><path d="M1.5 6h8.5M6.5 2.5 10 6l-3.5 3.5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></button>

    <p class="alt">Ingat kata sandi Anda? <a href="{{ route('login') }}">Masuk ke aplikasi</a></p>
</form>
@endsection
