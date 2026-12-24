# Tes Selenium IWKBU

Tes end-to-end lewat browser (Chrome) untuk **semua fitur** aplikasi: 114 tes dalam 13 tahap yang
berjalan berurutan, mengikuti alur kerja nyata dari upload Excel sampai reset data.

## Menjalankan

Dari root proyek:

```bash
tests/Selenium/run.sh                       # semua tes, Chrome tanpa jendela (±4 menit)
HEADLESS=0 tests/Selenium/run.sh            # tampilkan jendela Chrome
tests/Selenium/run.sh test_08_kunjungan_petugas.py   # sebagian (tahap 2 & 3 & 7 dibutuhkan lebih dulu)
KEEP=1 tests/Selenium/run.sh                # simpan DB & storage uji untuk diperiksa
PORT=8020 tests/Selenium/run.sh             # jika port 8010 terpakai
```

Butuh: PHP 8.4, PostgreSQL lokal (`createdb`/`dropdb`), Google Chrome, Python 3.
Virtualenv (`.venv`) dibuat otomatis saat pertama kali dijalankan.

## Aman untuk data

`run.sh` selalu memakai lingkungan **terpisah**, lalu menghapusnya setelah selesai:

- database baru `iwkbu_selenium` (database utama `iwkbu` dan Railway tidak disentuh);
- folder storage sementara untuk upload, log, dan email;
- server lokal `127.0.0.1:8010`.

Tes menolak berjalan ke alamat selain `127.0.0.1`/`localhost`, karena tahap terakhir **mereset semua data**.
Setelah tes, `run.sh` mengecek bahwa tidak ada file baru di `storage/` proyek.

## Cakupan

| Tahap | File | Yang diuji |
|---|---|---|
| 1 | `test_01_publik_dan_login.py` | Landing page, PWA (manifest, service worker, offline), redirect ke login, salah sandi, validasi, akun terkunci setelah 5 kali salah, logout |
| 2 | `test_02_upload_excel.py` | Tolak file non-Excel, upload, pratinjau (rumus Excel terbaca sebagai hasil), unduh file asli, eksekusi sinkronisasi, hasil master data, **tagihan otomatis = bulan menunggak × tarif**, hapus dokumen |
| 3 | `test_03_pengguna_dan_pendaftaran.py` | Daftar mandiri petugas, validasi, akun nonaktif ditolak, aktivasi admin, tambah pengguna semua peran, email ganda, edit, hapus, lupa & reset kata sandi (email dibaca dari log) |
| 4 | `test_04_role_dan_hak_akses.py` | Daftar role, tambah/cabut permission dan efeknya langsung |
| 5 | `test_05_master_data.py` | Tambah/ubah/hapus cabang, perusahaan, jenis kendaraan, tarif, kendaraan; validasi; drill-down Cabang → Perusahaan → Kendaraan; pencarian |
| 6 | `test_06_dashboard.py` | KPI (estimasi tunggakan dihitung ulang di tes), grafik, kartu ringkasan, drill-down cabang & perusahaan, filter tanggal & tahun, tampilan HP 390px, dashboard per peran |
| 7 | `test_07_tagihan.py` | Daftar Belum Lunas, batalkan, buat tagihan (pilih/batal pilih, total), mode edit, cetak → On Going |
| 8 | `test_08_kunjungan_petugas.py` | SPK (tambah/hapus petugas), PDF SPK, unggah SPK bertanda tangan, foto galeri dengan lokasi, **foto kamera** (kamera & GPS palsu), hapus foto, keterangan per kendaraan & massal, cari nopol, catat pembayaran, validasi, selesai, Data Selesai, PDF laporan |
| 9 | `test_09_verifikasi_pembayaran.py` | Filter status, bukti bayar, setujui, tolak (alasan wajib), hak hapus, sisa tagihan |
| 10 | `test_10_rekap_pembayaran.py` | Kartu perusahaan, cari, filter menunggak, rincian per jenis & kendaraan, bukti wajib, catat bayar, riwayat & pratinjau bukti, hak per peran |
| 11 | `test_11_hak_akses_per_peran.py` | Matriks 16 halaman × 5 peran, aksi POST terlarang (403), menu sidebar per peran |
| 12 | `test_12_profil.py` | Ubah profil, ubah sandi (salah & benar), konfirmasi sandi, hapus akun sendiri |
| 13 | `test_13_reset_data.py` | Tombol reset hanya Super Admin, reset seluruh data |

## Bug yang ditemukan tes ini (sudah diperbaiki)

Tes ini memeriksa perilaku yang benar, jadi kalau bug di bawah muncul lagi tesnya akan gagal.

1. **Zona waktu UTC.** Pukul 00.00–07.00 WIB aplikasi masih memakai tanggal kemarin, dan dashboard (tanggal PostgreSQL) bisa beda dengan tagihan (tanggal PHP). Sekarang aplikasi dan koneksi database memakai `Asia/Jakarta`.
2. **Edit Tarif selalu gagal**, karena kolom Nama & Tanggal Berlaku tidak ada di form. Ditemukan juga: nominal `35000.00` terbaca `3500000` (100×) saat disimpan.
3. **Edit Kendaraan rusak**: modal menampilkan `${vehicle.plate_number}` dan semua isian kosong.
4. **Tagihan manual salah hitung**: tersimpan 1× tarif, padahal seharusnya bulan menunggak × tarif.
5. **Tautan "unggah dari galeri" tidak berfungsi.**

## Struktur

- `run.sh`: menyiapkan DB/storage/server terpisah, menjalankan pytest, lalu membersihkan.
- `conftest.py`: data uji (Excel 12 kendaraan dibuat otomatis), helper UI, dan akun uji.
- `hasil/gagal/`: screenshot otomatis bila ada tes yang gagal (tidak masuk git).
