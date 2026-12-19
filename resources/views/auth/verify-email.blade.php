@extends('layouts.auth')

@section('title', 'Verifikasi Email')

@section('content')
<h1>Verifikasi email Anda</h1>
<p class="lead">Buka tautan verifikasi yang kami kirim ke email Anda. Belum menerima? Kirim ulang di bawah.</p>

@if (session('status') == 'verification-link-sent')
    <p class="notice" role="status">Tautan verifikasi baru sudah dikirim ke email Anda.</p>
@endif

<form method="POST" action="{{ route('verification.send') }}">
    @csrf
    <button type="submit" class="btn">Kirim ulang tautan verifikasi<svg viewBox="0 0 12 12" aria-hidden="true"><path d="M1.5 6h8.5M6.5 2.5 10 6l-3.5 3.5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
</form>

<form method="POST" action="{{ route('logout') }}" class="alt">
    @csrf
    <button type="submit" class="btn-text">Keluar dari akun</button>
</form>
@endsection
