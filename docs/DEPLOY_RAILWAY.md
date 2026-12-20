# Panduan Deploy IWKBU ke Railway

Panduan ini untuk menaruh aplikasi IWKBU di Railway sebagai versi demo atau uji coba.
Aplikasi dan database (PostgreSQL) sama-sama berada di satu project Railway.

> Sebelum mulai: pastikan kantor (PT Jasa Raharja) mengizinkan data kendaraan & perusahaan
> disimpan di server luar.

## Isi konfigurasi di repo

| File | Fungsi |
|---|---|
| `Dockerfile` | Membangun image: aset Vite, dependensi Composer, PHP 8.4 + FrankenPHP |
| `docker/start.sh` | Saat container menyala: siapkan folder storage, `migrate`, (opsional) seeder, cache konfigurasi, jalankan queue worker dan web server |
| `docker/php.ini` | Batas upload 20 MB, memori 512 MB, OPcache |
| `railway.json` | Railway memakai Dockerfile, health check ke `/up` |
| `.dockerignore` | `.env`, `vendor`, `node_modules`, file upload lokal tidak ikut masuk image |

Web server dan queue worker (untuk impor Excel) berjalan di **satu service**, karena keduanya
harus membaca file yang sama di volume.

Gambaran akhir project Railway:

```
Project IWKBU
├── Postgres      (database, punya volume sendiri)
└── project-iwkbu (aplikasi Laravel, volume di /app/storage/app)
```

---

## Langkah 1 — Buat project dan service aplikasi

1. Login ke <https://railway.com> pakai akun GitHub.
2. **New Project → Deploy from GitHub repo →** pilih `renataaa-hub/project-iwkbu`.
   Kalau repo tidak muncul, beri izin Railway ke repo tersebut (pemilik repo, Renata, mungkin perlu menyetujui).
3. Deploy pertama boleh gagal dulu karena variabel belum diisi. Lanjutkan saja.
4. Di service aplikasi, buka **Settings**:
   - **Source → Branch**: pilih `main` (setelah PR di-merge) atau `fitur/pengembangan-iwkbu` untuk uji coba.
   - **Deploy → Region**: pilih **Southeast Asia (Singapore)**.

Railway otomatis membaca `railway.json` dan membangun dari `Dockerfile`.

## Langkah 2 — Tambah database PostgreSQL

1. Di kanvas project: **+ Create → Database → PostgreSQL**.
2. Buka service **Postgres → Settings → Region**: samakan dengan aplikasi (**Singapore**).

Railway membuat variabel koneksi otomatis di service Postgres (`DATABASE_URL` untuk jaringan
internal, `DATABASE_PUBLIC_URL` untuk akses dari luar).

## Langkah 3 — Pasang volume untuk file upload (wajib)

Tanpa volume, file Excel, bukti pembayaran, dan foto kunjungan **hilang setiap kali deploy ulang**.

1. Klik kanan service aplikasi → **Attach Volume**.
2. **Mount path**: `/app/storage/app`
3. Ukuran awal 1–5 GB sudah cukup.

## Langkah 4 — Isi variabel aplikasi

Buka service aplikasi → **Variables → Raw Editor**, tempel lalu ganti nilai yang bertanda `<...>`:

```env
APP_NAME="IWKBU Jatim"
APP_ENV=production
APP_DEBUG=false
APP_KEY=<hasil php artisan key:generate --show>
APP_URL=https://<domain-railway-anda>.up.railway.app
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

LOG_CHANNEL=stderr
LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_URL=${{Postgres.DATABASE_URL}}

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
DB_QUEUE_RETRY_AFTER=3700
FILESYSTEM_DISK=local

SUPERADMIN_EMAIL=<email admin>
SUPERADMIN_PASSWORD=<sandi kuat, minimal 12 karakter>
RUN_SEEDERS=true
```

Catatan:
- `DB_URL=${{Postgres.DATABASE_URL}}` ditulis persis begitu. Railway menggantinya sendiri dengan
  alamat database lewat jaringan internal (cepat, tidak lewat internet). Kalau nama service database
  Anda bukan `Postgres`, sesuaikan nama di dalam `${{ }}`.
- `APP_KEY`: jalankan `php artisan key:generate --show` di laptop, salin hasilnya (diawali `base64:`).
  Jangan diganti setelah aplikasi dipakai, karena sesi dan data terenkripsi jadi tidak terbaca.
- `DB_QUEUE_RETRY_AFTER=3700` harus lebih besar dari batas waktu job impor Excel (3600 detik),
  supaya impor besar tidak dijalankan dua kali.
- `APP_URL` diisi setelah domain dibuat di Langkah 5, lalu deploy ulang.
- Kalau data lokal akan disalin (Langkah 7A), isi `RUN_SEEDERS=false` sejak awal: role, izin, dan
  user ikut tersalin dari lokal.

## Langkah 5 — Buat domain

Service aplikasi → **Settings → Networking → Generate Domain.** Railway memberi alamat
`https://xxxx.up.railway.app` (HTTPS otomatis). Masukkan alamat itu ke `APP_URL`, lalu **Deploy** ulang.

HTTPS penting: kamera, lokasi foto kunjungan, dan PWA (pasang aplikasi di HP) hanya jalan lewat HTTPS.

## Langkah 6 — Deploy

1. Tekan **Deploy**. Pantau **Deployments → View logs**. Urutan yang terlihat:
   `migrate` → seeder (bila aktif) → cache → web server menyala. Health check `/up` harus hijau.
2. Pilih salah satu cara mengisi data di Langkah 7.

## Langkah 7 — Isi data

### 7A. Salin data dari laptop (disarankan)

Semua data lokal ikut pindah: perusahaan, kendaraan, tagihan, kunjungan On Going, pembayaran, user,
role & izin. Excel tidak perlu diunggah ulang.

1. Service **Postgres → Variables** → salin nilai `DATABASE_PUBLIC_URL`.
2. Di folder project laptop, buat file `.env.production` (sudah masuk `.gitignore`, tidak ikut ter-push):

   ```env
   RAILWAY_DATABASE_URL=<tempel DATABASE_PUBLIC_URL di sini>
   ```

3. Minta Claude Code menyalin datanya, atau jalankan sendiri:

   ```bash
   set -a; . ./.env.production; set +a
   pg_dump --no-owner --no-acl -Fc -d "<koneksi database lokal>" -f iwkbu.dump
   pg_restore --no-owner --no-acl --clean --if-exists -d "$RAILWAY_DATABASE_URL" iwkbu.dump
   ```

4. File (foto kunjungan, bukti pembayaran, Excel) ada di `storage/app` laptop, bukan di database.
   Salin ke volume Railway:

   ```bash
   tar -czf storage-app.tgz -C storage/app .
   railway ssh "mkdir -p /app/storage/app && tar -xzf - -C /app/storage/app" < storage-app.tgz
   ```

   Kalau perintah `railway ssh` dengan input tidak didukung, unggah lewat cara lain yang disarankan
   Claude Code. File yang tertinggal hanya membuat foto/bukti lama tidak tampil; datanya tetap aman.

5. Login dengan akun yang sama seperti di laptop.

### 7B. Mulai dari kosong

1. Pastikan `RUN_SEEDERS=true`, deploy, lalu login dengan `SUPERADMIN_EMAIL` / `SUPERADMIN_PASSWORD`.
2. Ubah `RUN_SEEDERS` menjadi `false` setelah berhasil login.
3. Menu **Dokumen** → unggah Excel IWKBU terbaru, tunggu sinkronisasi selesai.
4. Buat tagihan lewat Railway CLI:

   ```bash
   npm i -g @railway/cli
   railway login
   railway link          # pilih project & service aplikasi
   railway ssh           # masuk ke container
   php artisan migrate:billings
   exit
   ```

Urutannya selalu: **impor Excel dulu, baru `migrate:billings`.**

---

## Backup database (penting)

Postgres di Railway tidak otomatis punya backup harian seperti layanan database khusus.

1. Buka service **Postgres → Backups** (bila tersedia di paket Anda) dan aktifkan jadwal backup.
2. Tetap simpan cadangan sendiri secara berkala, misalnya seminggu sekali dari laptop:

   ```bash
   ./scripts/backup-railway.sh
   ```

   Skrip ini mengunduh **database** (`pg_dump` di dalam container Postgres) dan **file upload**
   (foto kunjungan, bukti bayar, SPK, Excel dari volume aplikasi) ke
   `~/Documents/iwkbu-backups/<tanggal>/`, memeriksa keduanya tidak kosong, dan menyisakan
   8 backup terbaru (ubah dengan `KEEP=12 ./scripts/backup-railway.sh`).
   Syaratnya: `railway login`, folder sudah `railway link` ke project, dan SSH key terdaftar
   (`railway ssh keys list`). Database tidak perlu dibuka ke internet.

   Simpan backup di tempat aman (bukan di repo GitHub): isinya data perusahaan, kendaraan, dan akun.
   Cara memulihkan ada di komentar bagian atas skrip.

## Pemakaian sehari-hari

- **Update aplikasi**: push / merge ke branch yang dipilih di Langkah 1 → Railway build & deploy otomatis.
  Migrasi database ikut berjalan sendiri saat container menyala.
- **Lihat error**: **Deployments → View logs** (log Laravel dikirim ke sini, bukan ke file).
- **Perintah artisan lain**: `railway ssh`, lalu jalankan perintahnya (misalnya `php artisan queue:failed`).
- **Biaya**: pantau di **Usage**. Aplikasi dan database sama-sama dihitung. Pasang batas di
  **Settings → Usage Limits** agar tagihan tidak membengkak.

## Kalau ada masalah

| Gejala | Penyebab & solusi |
|---|---|
| Deploy gagal di health check | Lihat log. Biasanya koneksi database: cek `DB_URL=${{Postgres.DATABASE_URL}}` dan nama service database. |
| `SUPERADMIN_PASSWORD` error di log | Isi variabel itu (min. 12 karakter) atau set `RUN_SEEDERS=false`. |
| Halaman tampil tanpa CSS / ikon | `APP_URL` belum sesuai domain. Perbaiki lalu deploy ulang. |
| Login terus kembali ke halaman login | `SESSION_SECURE_COOKIE=true` tapi dibuka lewat `http://`. Buka lewat `https://`. |
| "419 Page Expired" | Sesi kedaluwarsa atau `APP_KEY` berubah. Muat ulang halaman, login lagi. |
| File upload / foto hilang setelah deploy | Volume belum dipasang atau mount path bukan `/app/storage/app`. |
| Impor Excel diam di "processing" | Lihat log untuk error queue worker. Jalankan `php artisan queue:failed` lewat `railway ssh`. |
| Upload Excel ditolak karena ukuran | Batas 20 MB di `docker/php.ini`. Naikkan `upload_max_filesize` dan `post_max_size` bila perlu. |
| `pg_restore` gagal tersambung | Pakai `DATABASE_PUBLIC_URL` (bukan `DATABASE_URL`, yang hanya bisa dipakai dari dalam Railway). |

## Pindah ke VPS nanti

1. Database: `pg_dump` dari `DATABASE_PUBLIC_URL`, lalu `pg_restore` ke PostgreSQL di VPS
   (untuk data sekitar 40 MB cukup beberapa menit).
2. File di volume (`storage/app`): kompres lewat `railway ssh`, salin ke VPS.
3. Variabel lingkungan: salin ke `.env` di VPS (pakai `APP_KEY` yang **sama**), ganti `DB_URL`.

`Dockerfile` yang sama juga bisa dipakai di VPS yang terpasang Docker.
