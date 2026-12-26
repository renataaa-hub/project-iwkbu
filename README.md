# IWKBU Monitoring & Penagihan

Aplikasi web untuk memantau tunggakan IWKBU (Iuran Wajib Kendaraan Bermotor Umum) dan mengelola
penagihan ke perusahaan angkutan, dibuat untuk PT Jasa Raharja Kanwil Jawa Timur.

Fitur utama:

- Upload data kendaraan dari Excel. Status lunas dan bulan menunggak dihitung dari tanggal akhir berlaku.
- Tagihan otomatis: bulan menunggak × tarif.
- Dashboard tunggakan per cabang dan perusahaan, juga di tampilan HP.
- Kunjungan penagihan: SPK, foto dengan lokasi, keterangan per kendaraan, dan laporan PDF.
- Pencatatan pembayaran, verifikasi oleh finance, dan rekap pembayaran.
- Master data (cabang, perusahaan, jenis kendaraan, tarif, kendaraan), pengguna, serta role dan hak akses.
- PWA: bisa dipasang di HP dan punya halaman offline.

Peran pengguna: Super Admin, Admin, Pimpinan, Finance, dan Petugas (`app/Enums/UserRole.php`).

## Teknologi

| Bagian | Yang dipakai |
|---|---|
| Backend | Laravel 13, PHP 8.3 atau lebih baru (Docker memakai PHP 8.4) |
| Database | PostgreSQL |
| Tampilan | Blade, Bootstrap/AdminLTE, Tailwind, Alpine.js, Vite |
| Paket utama | maatwebsite/excel, yajra/laravel-datatables, spatie/laravel-permission, barryvdh/laravel-dompdf, setasign/fpdi |
| Email | Brevo (`symfony/brevo-mailer`). Di lokal email hanya ditulis ke log. |
| Produksi | Docker (FrankenPHP) di Railway |

## Kebutuhan

- PHP 8.3 atau lebih baru dengan ekstensi `pdo_pgsql`, `gd`, `zip`, `intl`, `bcmath`, dan `exif`
- Composer 2
- Node.js 22 dan npm
- PostgreSQL

## Instalasi lokal

1. Pasang dependensi dan siapkan `.env`:

   ```bash
   composer install
   npm install
   cp .env.example .env
   php artisan key:generate
   ```

2. Atur database di `.env`. Contoh di `.env.example` mengarah ke Supabase (`DB_HOST=...pooler.supabase.com`,
   `DB_SSLMODE=require`). Untuk PostgreSQL lokal, buat database dulu (misalnya `createdb iwkbu`), lalu ubah:

   ```dotenv
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=iwkbu
   DB_USERNAME=<user PostgreSQL>
   DB_PASSWORD=<sandi PostgreSQL>
   DB_SSLMODE=prefer
   ```

3. Tambahkan variabel akun Super Admin ke `.env`. Kedua variabel ini tidak ada di `.env.example`
   (lihat bagian [Akun Super Admin](#akun-super-admin)):

   ```dotenv
   SUPERADMIN_EMAIL=<email admin>
   SUPERADMIN_PASSWORD=<sandi minimal 12 karakter>
   ```

4. Buat tabel dan data awal, lalu hubungkan folder upload publik:

   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

5. Jalankan aplikasi:

   ```bash
   composer run dev
   ```

   Perintah ini menjalankan web server, queue worker, log (`pail`), dan Vite sekaligus. Aplikasi bisa
   dibuka di `http://localhost:8000`.

   Queue worker **wajib berjalan**, karena eksekusi impor Excel diproses di latar belakang
   (`SyncDocumentUploadJob`, `QUEUE_CONNECTION=database`). Kalau menjalankan server sendiri, buka
   terminal lain dan jalankan `php artisan queue:work`.

Catatan tambahan:

- Zona waktu aplikasi dan koneksi database adalah `Asia/Jakarta` (WIB). Bisa diganti lewat
  `APP_TIMEZONE`, tetapi variabel itu tidak ada di `.env.example`.
- `composer run setup` juga tersedia, tetapi tidak menjalankan seeder, sehingga akun Super Admin belum dibuat.

## Akun Super Admin

Akun dibuat oleh `database/seeders/SuperAdminSeeder.php` saat menjalankan `php artisan db:seed` atau
`php artisan migrate --seed`. Urutan seeder di `DatabaseSeeder` adalah: role & izin, Super Admin,
pengaturan, lalu jenis kendaraan.

- Email diambil dari `SUPERADMIN_EMAIL`. Kalau kosong, dipakai alamat bawaan yang tertulis di seeder.
- Sandi diambil dari `SUPERADMIN_PASSWORD`.
  - Di produksi (`APP_ENV=production`), seeder **berhenti dengan error** kalau sandi kosong atau kurang dari 12 karakter.
  - Di lokal, sandi kosong diganti dengan sandi bawaan seeder. Selalu isi `SUPERADMIN_PASSWORD`, atau
    segera ganti sandinya lewat menu Profil setelah login pertama.
- Seeder aman dijalankan ulang. Kalau email itu sudah terdaftar, sandinya tidak ditimpa.

Akun lain (Admin, Pimpinan, Finance, Petugas) dibuat dari menu **Pengguna**. Petugas juga bisa
mendaftar sendiri, lalu menunggu diaktifkan admin.

## Docker

Proyek ini memakai satu `Dockerfile` tanpa `docker-compose`. Database PostgreSQL disiapkan terpisah.

Image dibangun dalam tiga tahap:

1. Build aset Vite dengan Node 22.
2. Instal dependensi PHP dengan Composer 2.
3. Runtime FrankenPHP dengan PHP 8.4 dan pengaturan `docker/php.ini` (upload maksimal 20 MB, memori 512 MB).

Variabel bawaan image: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_CHANNEL=stderr`, dan port `8080`.

Saat container dinyalakan, `docker/start.sh` menjalankan langkah berikut:

1. Membuat folder `storage` dan menjalankan `storage:link`.
2. Menjalankan `php artisan migrate --force`.
3. Menjalankan `php artisan db:seed --force`, hanya kalau `RUN_SEEDERS=true`.
4. Membuat cache untuk config, route, view, dan event.
5. Menjalankan queue worker di latar belakang (otomatis dijalankan ulang kalau berhenti).
6. Menjalankan web server FrankenPHP di `PORT` (bawaan 8080).

Contoh menjalankan di mesin sendiri:

```bash
docker build -t iwkbu .
docker run --env-file .env.docker -p 8080:8080 -v iwkbu-storage:/app/storage/app iwkbu
```

- `.env.docker` adalah file variabel milikmu sendiri: `APP_KEY`, koneksi database (`DB_*` atau `DB_URL`),
  `APP_URL`, `SESSION_SECURE_COOKIE`, dan seterusnya. Jangan masukkan file ini ke git.
- Kalau `RUN_SEEDERS=true`, isi juga `SUPERADMIN_EMAIL` dan `SUPERADMIN_PASSWORD` (minimal 12 karakter).
- Volume `/app/storage/app` menyimpan file upload: Excel, bukti bayar, serta foto dan SPK kunjungan.
  Tanpa volume, file hilang setiap kali container dibuat ulang.

## Deploy ke Railway

- `.railway/railway.ts` mengatur service `iwkbu-app`: build dari `Dockerfile`, health check `/up`,
  volume di `/app/storage/app`, dan region Singapura. Database Postgres dan variabel environment diatur
  dari dashboard Railway.
- `.github/workflows/deploy.yml` menjalankan `railway up` setiap ada push atau merge ke `main`.
  Workflow ini butuh secret `RAILWAY_TOKEN` di GitHub.
- Langkah lengkap ada di [docs/DEPLOY_RAILWAY.md](docs/DEPLOY_RAILWAY.md).
- `scripts/backup-railway.sh` membackup database dan file upload dari Railway ke laptop, di luar folder proyek.

## Pengujian

```bash
php artisan test          # PHPUnit: tests/Feature dan tests/Unit
tests/Selenium/run.sh     # Tes browser end-to-end (Chrome), lihat tests/Selenium/README.md
```

Tes Selenium memakai database `iwkbu_selenium` dan storage sementara. Keduanya dihapus setelah tes
selesai, sehingga database utama tidak tersentuh.

## Struktur folder

```text
app/
  Console/        perintah artisan perawatan data (backfill, gabung/migrasi tagihan)
  DTOs/           objek data impor, tagihan, pembayaran
  Enums/          status tagihan, pembayaran, kunjungan, peran pengguna
  Http/           controller (Auth, Master, Transaction, Setting), request validasi, middleware
  Imports/        pembaca Excel (maatwebsite/excel)
  Jobs/           SyncDocumentUploadJob: eksekusi impor di queue
  Models/         model Eloquent
  Observers/      audit log & reaksi perubahan tagihan, pembayaran, dokumen
  Repositories/   akses data
  Services/       logika bisnis (dashboard, impor, master, transaksi)
  View/           komponen layout Blade
config/iwkbu.php  pengaturan khusus aplikasi (zona waktu kunjungan, nama queue, dll.)
database/
  migrations/     struktur tabel
  seeders/        role & izin, Super Admin, pengaturan, jenis kendaraan
docker/           php.ini dan start.sh untuk image produksi
docs/             panduan deploy Railway dan bukti pengujian black box
lang/id/          terjemahan Bahasa Indonesia
public/           landing page, PWA (manifest.webmanifest, sw.js, offline.html), ikon
resources/views/  tampilan Blade (dashboard, master, transaction, setting, auth)
routes/           web.php, auth.php, console.php
scripts/          backup-railway.sh
tests/
  Feature/, Unit/ tes PHPUnit
  Selenium/       tes browser end-to-end (Python + pytest)
.github/workflows/deploy.yml   deploy otomatis ke Railway
.railway/railway.ts            konfigurasi service Railway
Dockerfile                     image produksi
```
