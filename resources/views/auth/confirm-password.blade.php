@extends('layouts.auth')

@section('title', 'Konfirmasi Kata Sandi')

@section('content')
<h1>Konfirmasi kata sandi</h1>
<p class="lead">Bagian ini butuh konfirmasi. Tulis lagi kata sandi Anda untuk melanjutkan.</p>

<form method="POST" action="{{ route('password.confirm') }}" novalidate>
    @csrf

    <div class="field">
        <label for="password">Kata sandi</label>
        <input id="password" type="password" name="password" required autofocus autocomplete="current-password"
               @error('password') aria-invalid="true" aria-describedby="password-err" @enderror>
        @error('password')<p class="field__error" id="password-err">{{ $message }}</p>@enderror
    </div>

    <button type="submit" class="btn">Konfirmasi dan lanjutkan<svg viewBox="0 0 12 12" aria-hidden="true"><path d="M1.5 6h8.5M6.5 2.5 10 6l-3.5 3.5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
</form>
@endsection
