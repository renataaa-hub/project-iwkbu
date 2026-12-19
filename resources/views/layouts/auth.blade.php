<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title') | IWKBU Jasa Raharja</title>
    @include('partials.pwa')

    {{-- Tampilan disamakan dengan landing page: font Chivo, navy aplikasi, biru logo JR, panel ground sand --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chivo:wght@400..700&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg: #f5f7fa; --surface: #e8edf3; --ink: #14233a; --muted: #5a6679; --line: rgb(20 35 58 / .14);
            --action: #0067b1; --action-hover: #00579a; --action-ink: #f5f7fa;
            --danger: #b42318; --ok-bg: #e6f2ea; --ok-ink: #1d5c37;
            --ground-bg: #d9ccb7; --ground-surface: #e9e0d2; --ground-ink: #2a2622; --ground-accent: #a8794a;
            --font: "Chivo", system-ui, sans-serif;
            --r-btn: 8px; --r-md: 12px; --r-lg: 20px;
        }
        *, *::before, *::after { box-sizing: border-box; }
        html, body { margin: 0; }
        body { min-height: 100svh; background: var(--bg); color: var(--ink); font: 400 16px/1.5 var(--font); -webkit-font-smoothing: antialiased; }
        a { color: inherit; }
        :focus-visible { outline: 2px solid var(--action); outline-offset: 2px; }

        .auth { display: grid; grid-template-columns: minmax(0, 1fr); min-height: 100svh; }
        @media (min-width: 1024px) { .auth { grid-template-columns: minmax(0, 7fr) minmax(0, 5fr); } }

        /* panel kiri: ground sand dengan satu cahaya lembut, seperti hero landing page */
        .auth__art { display: none; position: relative; overflow: hidden; margin: 16px 0 16px 16px; border-radius: var(--r-lg); color: var(--ground-ink);
            background:
                radial-gradient(70% 60% at 18% 12%, color-mix(in oklab, var(--ground-surface) 80%, white), transparent 70%),
                radial-gradient(60% 50% at 90% 100%, color-mix(in oklab, var(--ground-bg) 80%, var(--ground-accent)), transparent 70%),
                var(--ground-bg); }
        @media (min-width: 1024px) { .auth__art { display: flex; flex-direction: column; justify-content: space-between; padding: 48px; } }
        .auth__art h2 { margin: 0; max-width: 13ch; font-weight: 400; font-size: clamp(40px, 3.6vw, 56px); line-height: 1.04; letter-spacing: -0.03em; }
        .auth__art p { margin: 16px 0 0; max-width: 40ch; font-size: 18px; line-height: 1.5; }
        .auth__legal { margin: 0; font-size: 14px; color: #5a534a; max-width: none !important; }

        /* kartu ringkasan kunjungan, sama dengan kartu kecil di hero */
        .jr-card { width: 320px; margin-top: 40px; background: #fff; color: #16181a; border-radius: 12px; padding: 14px 16px; font-size: 14px; line-height: 1.4;
            box-shadow: 0 0 0 1px rgb(0 0 0 / .06), 0 14px 32px -18px rgb(0 0 0 / .35); }
        .jr-card__row { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 4px; }
        .jr-card__row b { font-weight: 500; }
        .jr-chip { display: inline-flex; align-items: center; gap: 5px; height: 22px; padding: 0 8px; border-radius: 99px; font-size: 13px; font-weight: 500; background: #fdf0dc; color: #7a4a00; white-space: nowrap; }
        .jr-chip::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
        .jr-line { display: flex; align-items: center; gap: 10px; padding: 7px 0; font-size: 13px; color: #3d4247; border-top: 1px solid rgb(0 0 0 / .06); }
        .jr-line i { width: 18px; height: 18px; border-radius: 50%; flex: none; display: grid; place-items: center; background: #e3effa; color: #00538f; font-style: normal; font-size: 12px; font-weight: 500; }
        .jr-line b { font-weight: 500; color: #16181a; }

        /* panel kanan: logo, judul dan formulir */
        .auth__main { display: flex; flex-direction: column; padding: 24px; }
        @media (min-width: 640px) { .auth__main { padding: 32px 48px; } }
        .auth__top { display: flex; align-items: center; justify-content: space-between; gap: 16px; min-height: 44px; }
        @media (min-width: 1024px) { .auth__top { justify-content: flex-end; } .auth__top .brand { display: none; } }
        .brand { display: inline-flex; align-items: center; gap: 10px; font-size: 20px; letter-spacing: -0.01em; text-decoration: none; }
        .brand img { width: 28px; height: 28px; }
        .back { display: inline-flex; align-items: center; min-height: 44px; font-size: 15px; font-weight: 500; text-decoration: underline; text-underline-offset: 4px; text-decoration-color: var(--line); }
        .back:hover { text-decoration-color: currentColor; }

        .auth__body { width: 100%; max-width: 420px; margin: auto; padding: 48px 0; }
        .auth__body h1 { margin: 0; font-weight: 400; font-size: clamp(32px, 2.6vw, 40px); line-height: 1.1; letter-spacing: -0.03em; }
        .lead { margin: 12px 0 32px; color: var(--muted); }

        .notice { margin: 0 0 24px; padding: 12px 16px; border-radius: var(--r-md); background: var(--ok-bg); color: var(--ok-ink); font-size: 15px; }
        .notice--error { background: #fdecea; color: var(--danger); }

        .field { margin-bottom: 20px; }
        .field label { display: block; margin-bottom: 6px; font-size: 14px; font-weight: 500; }
        .field input, .field select { width: 100%; height: 48px; padding: 0 14px; border: 1px solid var(--line); border-radius: var(--r-btn); background: #fff; color: var(--ink); font: 400 16px var(--font); }
        .field select { appearance: none; padding-right: 40px; background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12'%3E%3Cpath d='M3 4.5l3 3 3-3' fill='none' stroke='%2314233a' stroke-width='1.5' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") right 14px center / 12px no-repeat; }
        .field input:focus, .field select:focus { outline: none; border-color: var(--action); box-shadow: 0 0 0 3px rgb(0 103 177 / .18); }
        .field [aria-invalid="true"] { border-color: var(--danger); }
        .field__hint { margin: 6px 0 0; font-size: 14px; color: var(--muted); }
        .field__error { margin: 6px 0 0; font-size: 14px; color: var(--danger); }

        .check { display: inline-flex; align-items: center; gap: 10px; min-height: 44px; margin: -8px 0 12px; font-size: 15px; cursor: pointer; }
        .check input { width: 18px; height: 18px; accent-color: var(--action); }

        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 10px; width: 100%; height: 48px; padding: 0 24px; border: 1px solid transparent; border-radius: var(--r-btn);
            background: var(--action); color: var(--action-ink); font: 500 16px var(--font); cursor: pointer; text-decoration: none; transition: background .15s ease, transform .15s ease; }
        .btn:hover { background: var(--action-hover); }
        .btn:active { transform: translateY(1px) scale(.985); }
        .btn:disabled { opacity: .7; cursor: progress; }
        .btn svg { width: 12px; height: 12px; transition: transform .15s ease; }
        @media (hover: hover) { .btn:hover svg { transform: translateX(3px); } }
        .spinner { width: 16px; height: 16px; border: 2px solid currentColor; border-right-color: transparent; border-radius: 50%; animation: spin .7s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        .alt { margin: 24px 0 0; text-align: center; color: var(--muted); font-size: 15px; }
        .alt a { color: var(--action); font-weight: 500; text-underline-offset: 4px; }

        .btn-text { min-height: 44px; padding: 0 8px; border: 0; background: none; color: var(--action); font: 500 15px var(--font); text-decoration: underline; text-underline-offset: 4px; cursor: pointer; }
        .forgot { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; margin: -8px 0 12px; }
        .forgot .check { margin: 0; }
        .forgot a { display: inline-flex; align-items: center; min-height: 44px; font-size: 15px; font-weight: 500; color: var(--action); text-underline-offset: 4px; }
        .hp { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }
        .auth__foot { font-size: 14px; color: var(--muted); }
        @media (min-width: 1024px) { .auth__foot { display: none; } }
    </style>
</head>
<body>
<div class="auth">
    <aside class="auth__art" aria-hidden="true">
        <a class="brand" href="{{ url('/') }}" tabindex="-1"><img src="{{ asset('images/logo-jr.png') }}" alt="">IWKBU Jatim</a>
        <div>
            <h2>Aplikasi penagihan IWKBU, Kanwil Jawa Timur</h2>
            <p>Tagihan per perusahaan, kunjungan lapangan dan verifikasi pembayaran di 8 kantor cabang dan Loket Kanwil.</p>
            <div class="jr-card">
                <div class="jr-card__row"><b>Kunjungan selesai</b><span class="jr-chip">Menunggu verifikasi</span></div>
                <div class="jr-line"><i>✓</i><span>Foto bukti kunjungan <b>tersimpan</b></span></div>
                <div class="jr-line"><i>✓</i><span><b>18 kendaraan</b> sudah diberi keterangan</span></div>
                <div class="jr-line"><i>✓</i><span>Bukti transfer <b>diunggah</b></span></div>
            </div>
        </div>
        <p class="auth__legal">&copy; {{ date('Y') }} PT Jasa Raharja Kantor Wilayah Jawa Timur</p>
    </aside>

    <main class="auth__main">
        <div class="auth__top">
            <a class="brand" href="{{ url('/') }}"><img src="{{ asset('images/logo-jr.png') }}" alt="">IWKBU Jatim</a>
            <a class="back" href="{{ url('/') }}">Kembali ke beranda</a>
        </div>
        <div class="auth__body">
            @yield('content')
        </div>
        <p class="auth__foot">&copy; {{ date('Y') }} PT Jasa Raharja Kantor Wilayah Jawa Timur</p>
    </main>
</div>

<script>
    // Cegah form terkirim berkali-kali karena tombol diklik berulang
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function () {
            var btn = form.querySelector('button[type="submit"]');
            if (!btn || btn.disabled) return;
            btn.disabled = true;
            btn.insertAdjacentHTML('afterbegin', '<span class="spinner submit-spinner" aria-hidden="true"></span>');
        });
    });
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('.submit-spinner').forEach(function (s) {
            var btn = s.closest('button'); s.remove(); if (btn) btn.disabled = false;
        });
    });
</script>
@stack('scripts')
</body>
</html>
