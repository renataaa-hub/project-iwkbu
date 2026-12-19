<!doctype html>
<html lang="id" data-type="software" data-radius="soft" data-ground="sand" data-buttons="arrow" data-motion>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>IWKBU Jatim: aplikasi penagihan untuk petugas Jasa Raharja</title>
<meta name="description" content="Aplikasi internal PT Jasa Raharja Kanwil Jawa Timur untuk membuat tagihan IWKBU, mencatat kunjungan ke perusahaan angkutan dan memverifikasi pembayaran.">
<meta property="og:type" content="website">
<meta property="og:title" content="IWKBU Jatim: aplikasi penagihan untuk petugas Jasa Raharja">
<meta property="og:description" content="Tagihan, kunjungan lapangan dan verifikasi pembayaran IWKBU dalam satu aplikasi.">
<meta property="og:image" content="{{ asset('landing/share.jpg') }}">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="{{ asset('icons/icon-192.png') }}" type="image/png">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta name="theme-color" content="#f5f7fa">
<!-- <link rel="canonical" href="https://[domain kantor]/"> menunggu domain produksi -->
<meta name="site-kind" content="software">
<meta name="page-type" content="software">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Chivo:wght@400..700&family=Chivo+Mono:wght@400..500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('landing/system.css') }}">
<link rel="stylesheet" href="{{ asset('landing/ui/cards.css') }}">
<link rel="stylesheet" href="{{ asset('landing/motion/motion.css') }}">
<link rel="stylesheet" href="{{ asset('landing/layout/layout.css') }}">
<style>
:root {
  --p-bg: #f5f7fa; --p-surface: #e8edf3; --p-ink: #14233a; --p-muted: #5a6679;
  --p-accent: #0067b1; --p-accent-ink: #f5f7fa; --p-action: #0067b1; --p-action-ink: #f5f7fa;
  --p-inv-bg: #14233a; --p-inv-surface: #213046; --p-inv-ink: #f5f7fa; --p-inv-muted: #97a0ad;
  --p-inv-accent: #f5f7fa; --p-inv-accent-ink: #14233a; --p-inv-action: #f5f7fa; --p-inv-action-ink: #14233a;
  --font-display: "Chivo", system-ui, sans-serif;
  --font-text: "Chivo", system-ui, sans-serif;
  --font-mono: "Chivo Mono", ui-monospace, "SFMono-Regular", Menlo, Consolas, monospace;
  --display-weight: 400;
  --display-tracking: -0.03em;
  --display-tracking-xl: -0.04em;
  --ly-scale: 0.96;
}
</style>
<link rel="stylesheet" href="{{ asset('landing/ui/base.css') }}">
<link rel="stylesheet" href="{{ asset('landing/ui/window/fragment.css') }}">
<link rel="stylesheet" href="{{ asset('landing/ui/doc/fragment.css') }}">
<link rel="stylesheet" href="{{ asset('landing/ui/stat/fragment.css') }}">
<link rel="stylesheet" href="{{ asset('landing/ui/checklist/fragment.css') }}">
<link rel="stylesheet" href="{{ asset('landing/ui/notify/fragment.css') }}">
<script>document.documentElement.classList.add('m-enter');setTimeout(()=>document.documentElement.classList.add('m-enter-done'),700)</script>
<script>document.documentElement.classList.add('mo-js');setTimeout(()=>document.documentElement.classList.add('mo-safe'),2500)</script>
<link rel="modulepreload" href="{{ asset('landing/moments/moments.js') }}">
<link rel="modulepreload" href="{{ asset('landing/moments/lib.js') }}">
<link rel="modulepreload" href="{{ asset('landing/moments/liquid-type/moment.js') }}">
<style>
  /* logo klien di nav dan footer */
  .nav__logo img { width: 28px; height: 28px; flex: none; }
  .footer--dark .nav__logo img { width: 48px; height: 48px; }

  /* hero collage: tanah terang dengan satu cahaya lembut di belakang jendela aplikasi */
  .hero__art { background:
      radial-gradient(70% 60% at 18% 12%, color-mix(in oklab, var(--ground-surface) 80%, white), transparent 70%),
      radial-gradient(60% 50% at 90% 100%, color-mix(in oklab, var(--ground-bg) 80%, var(--ground-accent)), transparent 70%),
      var(--ground-bg); }
  .hero__art > .ly-piece--note { left: var(--s-6); bottom: var(--s-6); width: 300px; z-index: 2; }
  .hero__proof { font-size: var(--t-small); color: var(--muted); }
  .ly-piece--main .ui-win__main { padding-right: var(--ly-cut-room); }
  .ui-win__crumb img { width: 16px; height: 16px; margin-right: 6px; vertical-align: -3px; }
  @media (max-width: 1023px) { .hero__art > .ly-piece--note { left: var(--s-4); bottom: var(--s-4); width: 270px; } }

  /* kartu kecil hasil kunjungan di hero */
  .jr-card { background: #fff; color: #16181a; border-radius: 12px; padding: 14px 16px; font: 400 14px/1.4 var(--font-text);
    box-shadow: 0 0 0 1px rgb(0 0 0 / .06), 0 14px 32px -18px rgb(0 0 0 / .35); }
  .jr-card__row { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 4px; }
  .jr-card__row b { font-weight: 500; font-size: 14px; }
  .jr-chip { display: inline-flex; align-items: center; gap: 5px; height: 22px; padding: 0 8px; border-radius: 99px; font-size: 13px; font-weight: 500; background: #fdf0dc; color: #7a4a00; white-space: nowrap; }
  .jr-chip::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
  .jr-line { display: flex; align-items: center; gap: 10px; padding: 7px 0; font-size: 13px; color: #3d4247; border-top: 1px solid rgb(0 0 0 / .06); }
  .jr-line i { width: 18px; height: 18px; border-radius: 50%; flex: none; display: grid; place-items: center; background: #e3effa; color: #00538f; font-style: normal; font-size: 13px; font-weight: 500; }
  .jr-line b { font-weight: 500; color: #16181a; }

  /* app-frame: daftar tagihan di samping surat tagihan yang terbuka */
  .app.ui { display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); margin-top: var(--s-7); background: var(--u-bg); border: 1px solid var(--u-border); border-radius: var(--u-r); box-shadow: var(--u-shadow); }
  .app > .app__pane { position: relative; min-width: 0; min-height: 0; overflow: hidden; }
  .app > .app__pane + .app__pane { border-left: 1px solid var(--u-line); }
  .app > .app__pane > .ui-panel { width: 100%; border: 0; border-radius: 0; box-shadow: none; }
  .app > .app__pane::after { content: ""; position: absolute; inset: auto 0 0 0; height: 64px; background: linear-gradient(transparent, var(--u-bg)); pointer-events: none; }
  .app .ui-doc { padding: var(--s-6); }
  @media (min-width: 1024px) and (max-width: 1279px) { .app.ui { grid-template-columns: minmax(0, 4fr) minmax(0, 8fr); } }
  @media (max-width: 1023px) {
    .app.ui { grid-template-columns: minmax(0, 1fr); grid-template-rows: auto minmax(0, 1fr); }
    .app > .app__pane--list { max-height: 252px; }
    .app > .app__pane--list::after { display: none; }
    .app .ui-win__side { display: none; }
    .app .ui-win__body { grid-template-columns: minmax(0, 1fr); }
    .app > .app__pane + .app__pane { border-left: 0; border-top: 1px solid var(--u-line); }
  }
  @media (max-width: 639px) {
    .app.ui { grid-template-rows: minmax(0, 1fr); }
    .app > .app__pane--list { display: none; }
    .app > .app__pane + .app__pane { border-top: 0; }
    .app .ui-doc { padding: var(--s-4); }
  }

  /* tiga langkah: satu tinggi panel untuk seluruh grup */
  #alur .panel { --p-h: 300px; }
  @media (min-width: 640px) and (max-width: 1279px) { #alur { --h: 2; } }
  @media (max-width: 639px) { #alur .panel { --p-h: 200px; } }

  /* 1024 sampai 1279: tombol hero bertumpuk di kolom teks yang sempit; FAQ selebar wrap dalam dua kolom */
  @media (min-width: 1024px) and (max-width: 1279px) {
    .hero__text .btn-row { flex-direction: column; align-items: stretch; }
    #alur .panel { --p-h: 420px; }
    #faq .faq { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); column-gap: 24px; align-items: start; }
    #faq .faq__item { grid-column: span 6; }
  }
  @media (min-width: 640px) and (max-width: 1023px) { #alur .panel { --p-h: 420px; } }
  @media (min-width: 640px) and (max-width: 1279px) { #faq .grid > * { grid-column: 1 / -1; } }

  /* ikon PWA aplikasi di kolom FAQ */
  .faq__app { width: 160px; height: 160px; border-radius: 36px; margin-top: var(--s-6); box-shadow: 0 0 0 1px rgb(0 0 0 / .06), 0 18px 40px -24px rgb(20 35 58 / .5); }
  @media (max-width: 639px) { .faq__app { width: 120px; height: 120px; border-radius: 28px; } }

  /* pernyataan dengan moment liquid-type */
  #peran .wrap { display: flex; flex-direction: column; }
  #peran .mo-lt__type { max-width: 12ch; }
  #peran .t-lead { margin-top: var(--s-7); max-width: 46ch; }
</style>
</head>
<body>
<!-- type: software (aplikasi internal penagihan IWKBU)
     deal: hero collage, nav nav-centre (nav-cards didealkan ulang: tidak ada foto), close close-type, footer footer-dark,
           rhythm space, buttons arrow, mark logo klien (JR), ground sand, palet brand klien (navy aplikasi + biru logo), font chivo
     moments: liquid-type di #peran (pernyataan peran pengguna) -->

<header class="nav nav--centre">
  <div class="wrap nav__bar">
    <a class="skip-link" href="#top">Lewati ke konten</a>
    <a class="nav__logo" href="#top"><img src="{{ asset('images/logo-jr.png') }}" alt="" width="28" height="28">IWKBU Jatim</a>
    <nav class="nav__links" aria-label="Utama">
      <div class="nav__item">
        <a class="nav__link" href="#aplikasi">Aplikasi <svg class="chev" viewBox="0 0 12 12" aria-hidden="true"><path d="M3 4.5l3 3 3-3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
        <div class="nav__menu">
          <div class="wrap grid">
            <div class="menu-col span-3">
              <p class="t-label">Penagihan</p>
              <a href="#aplikasi">Tagihan perusahaan<span>Satu tagihan aktif per perusahaan</span></a>
              <a href="#alur">Kunjungan lapangan<span>Kendaraan ditandai di lokasi</span></a>
            </div>
            <div class="menu-col span-3">
              <p class="t-label">Pembayaran</p>
              <a href="#alur">Verifikasi finance<span>Bukti transfer dicek sebelum lunas</span></a>
              <a href="#peran">Dasbor pimpinan<span>Tunggakan per cabang</span></a>
            </div>
          </div>
        </div>
      </div>
      <div class="nav__item"><a class="nav__link" href="#peran">Peran</a></div>
      <div class="nav__item"><a class="nav__link" href="#alur">Alur</a></div>
      <div class="nav__item"><a class="nav__link" href="#faq">Pertanyaan</a></div>
    </nav>
    <div class="nav__actions">
      <a class="nav__link" href="{{ route('register') }}">Daftar</a>
      <a class="btn btn--primary" href="{{ route('login') }}">Masuk ke aplikasi</a>
    </div>
    <button class="nav__toggle" type="button" aria-expanded="false" aria-label="Menu">
      <svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true"><path d="M2 5h14M2 13h14" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
    </button>
  </div>
</header>

<main id="top">
  <section class="hero hero--collage" data-enter aria-labelledby="hero-h">
    <div class="wrap"><div class="hero-text grid hero__grid">
      <div class="hero__text span-5">
        <h1 id="hero-h">Aplikasi penagihan IWKBU, Kanwil Jawa Timur</h1>
        <p class="hero__lead">Buat tagihan per perusahaan angkutan, tandai tiap kendaraan saat kunjungan, lalu finance memverifikasi pembayarannya. Dipakai di 8 kantor cabang dan Loket Kanwil.</p>
        <div class="btn-row">
          <a class="btn btn--primary" href="{{ route('login') }}">Masuk ke aplikasi<svg class="m-arrow" viewBox="0 0 12 12" aria-hidden="true"><path class="m-arrow__stem" d="M1 6h8"/><path class="m-arrow__head" d="M4.5 2.5 8 6l-3.5 3.5"/></svg></a>
          <a class="btn btn--secondary" href="{{ route('register') }}">Daftar sebagai petugas</a>
        </div>
        <p class="hero__proof">Bisa dipasang di layar utama ponsel.</p>
      </div>
      <div class="hero__art span-6 start-7" role="img" aria-label="Daftar kendaraan dalam satu kunjungan penagihan, ditandai satu per satu sebagai sudah bayar, dan ringkasan kunjungan yang menunggu verifikasi finance">
        <div class="ly-piece ly-piece--main" aria-hidden="true">
          <div class="ui ui-panel ui-win" data-ui="window" data-open="Belum diisi" data-work="Dicek" data-done="Sudah bayar">
            <div class="ui-win__bar">
              <span class="ui-dots" aria-hidden="true"><i></i><i></i><i></i></span>
              <span class="ui-win__crumb"><img src="{{ asset('images/logo-jr.png') }}" alt="">Kunjungan <i>/</i> <b>On Going</b></span>
              <span class="ui-spacer"></span>
              <span class="ui-win__search" aria-hidden="true"><svg class="ui-icon" viewBox="0 0 16 16"><circle cx="7" cy="7" r="4.5"/><path d="m10.5 10.5 3 3"/></svg><span class="ui-win__ph">Cari nopol</span></span>
            </div>
            <div class="ui-win__body">
              <nav class="ui-win__side" aria-hidden="true">
                <span class="ui-win__nav"><svg class="ui-icon" viewBox="0 0 16 16"><path d="M3 2.5h10v11H3z"/><path d="M5.5 6h5M5.5 9h5"/></svg>Tagihan</span>
                <span class="ui-win__nav is-on"><svg class="ui-icon" viewBox="0 0 16 16"><circle cx="8" cy="6" r="2.5"/><path d="M3.5 13.5c.6-2.3 2.4-3.5 4.5-3.5s3.9 1.2 4.5 3.5"/></svg>Kunjungan</span>
                <span class="ui-win__nav"><svg class="ui-icon" viewBox="0 0 16 16"><path d="m3.5 8.4 2.8 2.8 6.2-6.4"/></svg>Pembayaran</span>
                <span class="ui-win__nav"><svg class="ui-icon" viewBox="0 0 16 16"><circle cx="8" cy="8" r="5.5"/><path d="M8 5v3l2 1.5"/></svg>Kendaraan</span>
                <span class="ui-win__label">Cabang</span>
                <span class="ui-win__nav"><span class="ui-win__hash">#</span>Malang</span>
                <span class="ui-win__nav"><span class="ui-win__hash">#</span>Jember</span>
              </nav>
              <div class="ui-win__main">
                <div class="ui-win__cols" aria-hidden="true"><span>Nopol</span><span>Trayek</span><span>Keterangan</span><span>Jam</span></div>
                <ul class="ui-win__rows">
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="1">N</span><span class="ui-win__who">N 7421 UA</span><span class="ui-win__sub">Bus AKDP</span><span class="ui-win__st is-done" data-st>Sudah bayar</span><span class="ui-win__age">09.12</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="1">N</span><span class="ui-win__who">N 7436 UA</span><span class="ui-win__sub">Bus AKDP</span><span class="ui-win__st" data-st>Belum diisi</span><span class="ui-win__age">09.14</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="3">N</span><span class="ui-win__who">N 7502 UB</span><span class="ui-win__sub">Bus AKDP</span><span class="ui-win__st" data-st>Belum diisi</span><span class="ui-win__age">09.15</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="4">N</span><span class="ui-win__who">N 7519 UB</span><span class="ui-win__sub">Bus pariwisata</span><span class="ui-win__st is-you" data-st>Cadangan</span><span class="ui-win__age">09.17</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="3">N</span><span class="ui-win__who">N 7588 UB</span><span class="ui-win__sub">Bus AKDP</span><span class="ui-win__st" data-st>Belum diisi</span><span class="ui-win__age">09.18</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="5">N</span><span class="ui-win__who">N 7601 UA</span><span class="ui-win__sub">Bus AKDP</span><span class="ui-win__st is-done" data-st>Sudah bayar</span><span class="ui-win__age">09.20</span></li>
                </ul>
              </div>
            </div>
          </div>
        </div>
        <div class="ly-piece ly-piece--note jr-card" aria-hidden="true" data-ly-steps="700">
          <div class="jr-card__row"><b>Kunjungan selesai</b><span class="jr-chip" data-step data-step-at="4">Menunggu verifikasi</span></div>
          <div class="jr-line" data-step><i>✓</i><span>Foto bukti kunjungan <b>tersimpan</b></span></div>
          <div class="jr-line" data-step><i>✓</i><span><b>18 kendaraan</b> sudah diberi keterangan</span></div>
          <div class="jr-line" data-step><i>✓</i><span>Bukti transfer <b>diunggah</b></span></div>
        </div>
      </div>
    </div></div>
  </section>

  <section class="section" id="aplikasi" aria-labelledby="aplikasi-h">
    <div class="wrap">
      <div class="grid grid--top">
        <h2 id="aplikasi-h" class="span-5">Tagihan IWKBU tiap perusahaan dalam satu layar</h2>
        <div class="span-6 start-7 stack-4">
          <p>Admin memilih perusahaan, aplikasi mengambil kendaraan yang jatuh tempo, lalu surat tagihannya siap dicetak. Sisa tagihan berkurang begitu finance menyetujui pembayaran.</p>
          <p><a class="link" href="#alur">Lihat alur penagihan</a></p>
        </div>
      </div>
      <div class="ui app fill" role="img" aria-label="Daftar tagihan per cabang di samping surat tagihan IWKBU yang sedang dibuka" data-ui-pause-host>
        <div class="app__pane app__pane--list">
          <div class="ui ui-panel ui-win" data-ui="window" data-open="Belum bayar" data-work="Dikunjungi" data-done="Lunas" aria-hidden="true">
            <div class="ui-win__bar">
              <span class="ui-dots" aria-hidden="true"><i></i><i></i><i></i></span>
              <span class="ui-win__crumb"><img src="{{ asset('images/logo-jr.png') }}" alt="">Tagihan <i>/</i> <b>Aktif</b></span>
              <span class="ui-spacer"></span>
            </div>
            <div class="ui-win__body">
              <nav class="ui-win__side" aria-hidden="true">
                <span class="ui-win__nav is-on">Aktif</span>
                <span class="ui-win__nav">Sebagian</span>
                <span class="ui-win__nav">Lunas</span>
                <span class="ui-win__nav">Dibatalkan</span>
              </nav>
              <div class="ui-win__main">
                <div class="ui-win__cols" aria-hidden="true"><span>Cabang</span><span>Tagihan</span><span>Status</span><span>Masuk</span></div>
                <ul class="ui-win__rows">
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="1">ML</span><span class="ui-win__who">Cabang Malang</span><span class="ui-win__sub">Bus AKDP, 18 kendaraan</span><span class="ui-win__st" data-st>Belum bayar</span><span class="ui-win__age">17/12</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="2">SB</span><span class="ui-win__who">Cabang Surabaya</span><span class="ui-win__sub">Bus pariwisata, 9 kendaraan</span><span class="ui-win__st" data-st>Belum bayar</span><span class="ui-win__age">17/12</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="3">JR</span><span class="ui-win__who">Cabang Jember</span><span class="ui-win__sub">Angkutan kota, 26 kendaraan</span><span class="ui-win__st is-you" data-st>Bayar sebagian</span><span class="ui-win__age">16/12</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="4">KD</span><span class="ui-win__who">Cabang Kediri</span><span class="ui-win__sub">Bus AKAP, 12 kendaraan</span><span class="ui-win__st" data-st>Belum bayar</span><span class="ui-win__age">16/12</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="5">MD</span><span class="ui-win__who">Cabang Madiun</span><span class="ui-win__sub">Bus AKDP, 7 kendaraan</span><span class="ui-win__st is-done" data-st>Lunas</span><span class="ui-win__age">15/12</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="1">PB</span><span class="ui-win__who">Cabang Probolinggo</span><span class="ui-win__sub">Angkutan barang, 15 kendaraan</span><span class="ui-win__st" data-st>Belum bayar</span><span class="ui-win__age">15/12</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="2">BJ</span><span class="ui-win__who">Cabang Bojonegoro</span><span class="ui-win__sub">Bus AKDP, 11 kendaraan</span><span class="ui-win__st is-done" data-st>Lunas</span><span class="ui-win__age">14/12</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="3">PM</span><span class="ui-win__who">Cabang Pamekasan</span><span class="ui-win__sub">Angkutan kota, 8 kendaraan</span><span class="ui-win__st" data-st>Belum bayar</span><span class="ui-win__age">13/12</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="4">LK</span><span class="ui-win__who">Loket Kanwil</span><span class="ui-win__sub">Bus pariwisata, 5 kendaraan</span><span class="ui-win__st is-done" data-st>Lunas</span><span class="ui-win__age">12/12</span></li>
                </ul>
              </div>
            </div>
          </div>
        </div>
        <div class="app__pane app__pane--open" data-ui-loop>
          <div class="ui ui-doc" data-ui="doc" aria-hidden="true">
            <article class="ui-doc__page">
              <div class="ui-doc__label">Surat tagihan IWKBU, Cabang Malang</div>
              <div class="ui-doc__title">Tagihan iuran wajib kendaraan bermotor umum</div>
              <div class="ui-doc__text">Berdasarkan data kendaraan, perusahaan Anda memiliki <mark class="ui-doc__mark is-on">18 kendaraan</mark> yang masa berlaku IWKBU-nya telah lewat.</div>
              <div class="ui-doc__text">Mohon melakukan pembayaran <mark class="ui-doc__mark" data-kind="Pembayaran" data-msg="Tunai, transfer, cek, EDC atau cara lain dicatat petugas." data-where="Form pembayaran">secara tunai atau transfer</mark> kepada petugas Jasa Raharja yang berkunjung.</div>
              <div class="ui-doc__text">Bukti transfer diunggah petugas ke aplikasi dan diperiksa bagian finance sebelum tagihan dinyatakan lunas.</div>
              <div class="ui-doc__text">Kendaraan yang rusak, dijual, menjadi cadangan atau berubah sifat dicatat sebagai keterangan saat kunjungan.</div>
              <div class="ui-doc__text">Surat ini dicetak dari aplikasi IWKBU Kanwil Jawa Timur.</div>
            </article>
            <aside class="ui-doc__note ui-panel is-on" aria-live="polite">
              <div class="ui-doc__kind"><span class="ui-doc__dot"></span><span data-doc-kind>Data</span></div>
              <div class="ui-doc__msg" data-doc-msg>Diambil dari tanggal jatuh tempo tiap kendaraan.</div>
              <div class="ui-doc__where" data-doc-where>Master kendaraan</div>
            </aside>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="section statement" id="peran" data-moment="liquid-type" aria-labelledby="peran-h">
    <div class="wrap">
      <h2 id="peran-h" class="mo-lt__type">Tiap peran melihat bagiannya</h2>
      <p class="t-lead">Petugas mencatat kunjungan, finance memverifikasi pembayaran, pimpinan memantau tunggakan per cabang, dan Super Admin mengaktifkan akun baru serta mengatur peran.</p>
    </div>
  </section>

  <section class="section" id="alur" style="--hm: 2" aria-labelledby="alur-h">
    <div class="wrap">
      <div class="section-head">
        <h2 id="alur-h">Penagihan IWKBU dalam 3 langkah</h2>
      </div>
      <div class="grid">
        <article class="card card--row card--open span-4 m-nolift">
          <span class="step-num">1</span>
          <h3>Buat tagihan perusahaan</h3>
          <p>Satu tagihan aktif per perusahaan, dihitung dari kendaraan yang jatuh tempo.</p>
          <div class="panel" role="img" aria-label="Grafik kendaraan jatuh tempo per hari">
            <div class="stage stage--fade-b"><div class="at-rise fit" style="--fit-max:400px;--ax:max(24px, 50% - 200px);--ay:40px;--ay-sm:16px" data-ui-loop>
              <div class="ui ui-panel ui-stat" data-ui="stat" data-from="38" data-to="46" data-suffix="" aria-hidden="true">
                <div class="ui-stat__head">
                  <div class="ui-stat__top">
                    <span class="ui-stat__label">Kendaraan jatuh tempo</span>
                    <span class="ui-stat__range">Cabang Malang</span>
                  </div>
                  <div class="ui-stat__line">
                    <span class="ui-stat__num" data-stat-num>46</span>
                    <span class="ui-stat__sub">belum ditagih</span>
                  </div>
                </div>
                <div class="ui-stat__chart">
                  <svg class="ui-stat__svg" viewBox="0 0 400 120" preserveAspectRatio="none" aria-hidden="true">
                    <path class="ui-stat__grid" d="M0 30.5H400M0 60.5H400M0 90.5H400"/>
                    <path class="ui-stat__cover" fill-rule="evenodd" d=""/>
                    <g class="ui-stat__bars"><rect rx="3" x="0.00" y="49.04" width="21.14" height="70.96"/><rect rx="3" x="29.14" y="40.86" width="21.14" height="79.14"/><rect rx="3" x="58.29" y="44.95" width="21.14" height="75.05"/><rect rx="3" x="87.43" y="36.76" width="21.14" height="83.24"/><rect rx="3" x="116.57" y="42.22" width="21.14" height="77.78"/><rect rx="3" x="145.71" y="34.04" width="21.14" height="85.96"/><rect rx="3" x="174.86" y="38.13" width="21.14" height="81.87"/><rect rx="3" x="204.00" y="29.94" width="21.14" height="90.06"/><rect rx="3" x="233.14" y="35.40" width="21.14" height="84.60"/><rect rx="3" x="262.29" y="25.85" width="21.14" height="94.15"/><rect rx="3" x="291.43" y="31.31" width="21.14" height="88.69"/><rect rx="3" x="320.57" y="23.12" width="21.14" height="96.88"/><rect rx="3" x="349.71" y="27.21" width="21.14" height="92.79"/><rect rx="3" x="378.86" y="16.30" width="21.14" height="103.70"/></g>
                  </svg>
                  <div class="ui-stat__axis" aria-hidden="true"><span>1 Des</span><span>8 Des</span><span>Hari ini</span></div>
                </div>
              </div>
            </div></div>
          </div>
        </article>
        <article class="card card--row card--open span-4 m-nolift">
          <span class="step-num">2</span>
          <h3>Petugas mengunjungi perusahaan</h3>
          <p>Petugas memberi keterangan tiap kendaraan, atau mengisi semuanya sekaligus.</p>
          <div class="panel" role="img" aria-label="Daftar tugas kunjungan penagihan yang dicentang satu per satu">
            <div class="stage stage--fade-b"><div class="at-rise fit" style="--fit-max:340px;--ax:max(24px, 50% - 170px);--ay:40px;--ay-sm:16px">
              <div class="ui ui-panel ui-checks" data-ui="checklist" aria-hidden="true">
                <div class="ui-checks__head">
                  <div class="ui-title">Kunjungan ke perusahaan</div>
                  <span class="ui-spacer"></span>
                  <div class="ui-meta" data-checks-count>2 dari 5</div>
                </div>
                <div class="ui-checks__bar"><i data-checks-bar style="--k:0.4"></i></div>
                <ul class="ui-checks__list">
                  <li class="ui-check is-done"><span class="ui-check__box"><svg viewBox="0 0 16 16"><path d="m4.5 8.2 2.3 2.3 4.7-5"/></svg></span><span class="ui-check__label">Mulai kunjungan dari tagihan</span></li>
                  <li class="ui-check is-done"><span class="ui-check__box"><svg viewBox="0 0 16 16"><path d="m4.5 8.2 2.3 2.3 4.7-5"/></svg></span><span class="ui-check__label">Ambil foto bukti di lokasi</span></li>
                  <li class="ui-check"><span class="ui-check__box"><svg viewBox="0 0 16 16"><path d="m4.5 8.2 2.3 2.3 4.7-5"/></svg></span><span class="ui-check__label">Isi keterangan 18 kendaraan</span></li>
                  <li class="ui-check"><span class="ui-check__box"><svg viewBox="0 0 16 16"><path d="m4.5 8.2 2.3 2.3 4.7-5"/></svg></span><span class="ui-check__label">Catat pembayaran tunai</span></li>
                  <li class="ui-check"><span class="ui-check__box"><svg viewBox="0 0 16 16"><path d="m4.5 8.2 2.3 2.3 4.7-5"/></svg></span><span class="ui-check__label">Selesaikan kunjungan</span></li>
                </ul>
              </div>
            </div></div>
          </div>
        </article>
        <article class="card card--row card--open span-4 m-nolift">
          <span class="step-num">3</span>
          <h3>Verifikasi pembayaran IWKBU</h3>
          <p>Finance melihat rekening pengirim dan bukti transfer, lalu menyetujui atau menolak.</p>
          <div class="panel" role="img" aria-label="Pemberitahuan pembayaran yang disetujui dan ditolak finance">
            <div class="stage stage--fade-b"><div class="at-rise fit" style="--fit-max:380px;--ax:32px;--ay:calc(100% - 180px);--ay-sm:calc(100% - 180px)">
              <div class="ui ui-notify" data-ui="notify" aria-hidden="true">
                <ul class="ui-notify__list" data-notify-list>
                  <li class="ui-note"><span class="ui-note__ico"><svg class="ui-icon" viewBox="0 0 16 16"><path d="m3.5 8.4 2.8 2.8 6.2-6.4"/></svg></span><span class="ui-note__text"><span class="ui-note__title">Pembayaran disetujui<time>baru</time></span><span class="ui-note__body">Cabang Malang, status Bayar sebagian</span></span></li>
                  <li class="ui-note"><span class="ui-avatar ui-note__av" data-tone="2">FN</span><span class="ui-note__text"><span class="ui-note__title">Finance membuka bukti<time>4 mnt</time></span><span class="ui-note__body">Transfer dari rekening perusahaan</span></span></li>
                  <li class="ui-note"><span class="ui-note__ico"><svg class="ui-icon" viewBox="0 0 16 16"><path d="M4 4l8 8M12 4l-8 8"/></svg></span><span class="ui-note__text"><span class="ui-note__title">Pembayaran ditolak<time>12 mnt</time></span><span class="ui-note__body">Nominal tidak sesuai bukti</span></span></li>
                </ul>
              </div>
            </div></div>
          </div>
        </article>
      </div>
    </div>
  </section>


  <section class="section" id="faq" style="--hm: 2" aria-labelledby="faq-h">
    <div class="wrap">
      <div class="grid grid--top">
        <div class="span-5 stack-4">
          <h2 id="faq-h">Pertanyaan tentang akun petugas</h2>
          <p class="muted">Pendaftaran, aktivasi dan pemakaian di ponsel.</p>
          <p><a class="link" href="#peran">Lihat peran pengguna</a></p>
          <img class="faq__app" src="{{ asset('icons/icon-512.png') }}" alt="Ikon aplikasi IWKBU seperti tampil di layar utama ponsel" width="160" height="160" loading="lazy" data-source="client" data-subject="ikon aplikasi IWKBU">
        </div>
        <div class="faq span-6 start-7">
          <div class="faq__item"><h3>Siapa yang bisa mendaftar?</h3><p>Petugas penagihan Jasa Raharja di Jawa Timur. Isi nama lengkap, email dan kantor cabang atau loket Anda.</p></div>
          <div class="faq__item"><h3>Kapan akun saya bisa dipakai?</h3><p>Setelah Super Admin mengaktifkan akun Anda. Sebelum itu, halaman masuk menolak dengan pesan bahwa akun belum diaktifkan.</p></div>
          <div class="faq__item"><h3>Bisakah peran saya diubah?</h3><p>Akun baru selalu berperan Petugas. Hanya Super Admin yang dapat mengubahnya menjadi Admin, Finance atau Pimpinan.</p></div>
          <div class="faq__item"><h3>Bisakah dipakai di ponsel?</h3><p>Bisa. Buka di Chrome atau Safari, lalu pilih Tambahkan ke Layar Utama. Kamera ponsel dipakai untuk foto bukti kunjungan.</p></div>
          <div class="faq__item"><h3>Siapa yang bisa melihat bukti transfer?</h3><p>Hanya pengguna yang berhak melihat pembayaran. Berkas bukti disimpan di penyimpanan privat, bukan di folder publik.</p></div>
        </div>
      </div>
    </div>
  </section>
</main>

<footer class="footer closing footer--dark ground-inverse" id="contact" aria-labelledby="close-h">
  <div class="wrap">
    <div class="closing__cta close--type">
      <div class="section-head">
        <h2 id="close-h">Lanjutkan penagihan hari ini</h2>
        <p class="t-small muted">Akun baru aktif setelah disetujui Super Admin.</p>
      </div>
      <a class="btn btn--primary btn--xl btn--wide" href="{{ route('login') }}">Masuk ke aplikasi<svg class="m-arrow" viewBox="0 0 12 12" aria-hidden="true"><path class="m-arrow__stem" d="M1 6h8"/><path class="m-arrow__head" d="M4.5 2.5 8 6l-3.5 3.5"/></svg></a>
    </div>
    <div class="closing__links">
      <div class="grid">
        <div class="span-4 stack-4">
          <a class="nav__logo" href="#top"><img src="{{ asset('images/logo-jr.png') }}" alt="" width="48" height="48">IWKBU Jatim</a>
          <p class="footer__lede">Aplikasi internal penagihan IWKBU.</p>
        </div>
        <div class="span-2 start-9 footer__col"><h3>Aplikasi</h3><ul><li><a href="#aplikasi">Tagihan</a></li><li><a href="#alur">Alur penagihan</a></li></ul></div>
        <div class="span-2 footer__col"><h3>Bantuan</h3><ul><li><a href="#peran">Peran pengguna</a></li><li><a href="#faq">Pertanyaan</a></li></ul></div>
      </div>
      <div class="footer__legal">
        <span>&copy; {{ date('Y') }} PT Jasa Raharja Kantor Wilayah Jawa Timur</span>
        <div class="socials"></div>
      </div>
    </div>
  </div>
</footer>

<nav class="actionbar" aria-label="Aksi cepat">
  <a class="btn btn--primary" href="{{ route('login') }}">Masuk ke aplikasi</a>
</nav>

<script type="module" src="{{ asset('landing/system.js') }}"></script>
<script type="module" src="{{ asset('landing/motion/motion.js') }}"></script>
<script type="module" src="{{ asset('landing/layout/layout.js') }}"></script>
</body>
</html>
