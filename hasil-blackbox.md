# Hasil Pengujian Black Box: Aplikasi IWKBU Monitoring & Penagihan

**Tanggal pengujian:** 25 Desember 2026

**Lingkungan pengujian:**

- **Database:**
  - PostgreSQL lokal khusus testing di 127.0.0.1: `iwkbu_blackbox` untuk PHPUnit dan `iwkbu_bbweb` untuk uji browser.
  - Database Railway/produksi dan database lokal utama `iwkbu` tidak disentuh.
  - Test PHPUnit memeriksa nama database dan host **sebelum** tabel dikosongkan, dan menolak berjalan jika bukan `iwkbu_blackbox`.
- **Data:** seluruh data dummy (nama perusahaan, nopol, dan akun fiktif).
- **Kode aplikasi:** tidak diubah selama pengujian awal. Temuan diperbaiki setelahnya, lalu seluruh kasus diuji ulang (lihat bagian *Perbaikan dan uji ulang*).
- **Alat:**
  - PHPUnit feature test: `tests/Feature/BlackboxTest.php`.
  - Uji browser Chrome (puppeteer): `docs/bukti-blackbox/uji-browser-bb07-bb23.mjs`.
  - Suite Selenium bawaan proyek (114 tes) sebagai bukti pendukung.
- **Bukti:** folder `docs/bukti-blackbox/`.
  - `phpunit-blackbox-awal.txt` dan `phpunit-blackbox-uji-ulang.txt`: keluaran PHPUnit sebelum dan sesudah perbaikan.
  - `selenium-114-tes-awal.txt` dan `selenium-114-tes-uji-ulang.txt`: keluaran Selenium sebelum dan sesudah perbaikan.
  - Screenshot dan PDF untuk BB-07 dan BB-23.

## Tabel hasil

| Kode | Langkah | Hasil aktual | Status | Bukti | Tanggal |
|---|---|---|---|---|---|
| BB-02 | Super Admin mengunggah `data.pdf` dan `data.csv`, lalu `besar.xlsx` berukuran 10,001 MB (10.241 KB). | Ketiganya ditolak. PDF/CSV memunculkan pesan "Format file yang didukung hanya Excel (.xlsx, .xls)."; file >10 MB memunculkan pesan "Ukuran file maksimal adalah 10MB.". Tidak ada dokumen yang tersimpan (0 baris). | Sesuai | `BlackboxTest::test_bb02_unggah_selain_excel_dan_lebih_10mb_ditolak`; Selenium `test_02_upload_excel.py::test_tolak_file_bukan_excel` | 25-12-2026 |
| BB-04 | Perusahaan sudah punya tagihan Belum Bayar, lalu Admin membuat tagihan baru untuk perusahaan yang sama. | Ditolak dengan pesan "Perusahaan ini masih memiliki tagihan yang belum lunas (No. INV-…)". Jumlah tagihan perusahaan tetap 1. | Sesuai | `test_bb04_tagihan_baru_untuk_perusahaan_dengan_tagihan_aktif_ditolak` | 25-12-2026 |
| BB-05 | Formulir buat tagihan dikirim dua kali dengan kunci idempotensi yang sama (simulasi klik ganda), lalu dikirim sekali lagi dengan kunci baru. | Kiriman kedua tidak diproses ulang, hanya diarahkan ke halaman tagihan yang sama. Kiriman ketiga ditolak aturan satu tagihan aktif. Hanya 1 tagihan tersimpan. | Sesuai | `test_bb05_kirim_formulir_tagihan_dua_kali_hanya_satu_tersimpan` | 25-12-2026 |
| BB-06a | Tagihan Rp 100.000 dibayar Rp 40.000, pembayaran **diverifikasi** finance, lalu Super Admin membatalkan tagihan. | Ditolak dengan pesan "Tagihan yang memiliki riwayat pembayaran tidak dapat dibatalkan…". Status tetap Bayar Sebagian. | Sesuai | `test_bb06a_batalkan_tagihan_dengan_pembayaran_terverifikasi_ditolak` | 25-12-2026 |
| BB-06b | Tagihan punya pembayaran Rp 40.000 yang **masih menunggu verifikasi**, lalu Super Admin membatalkan tagihan. | **Uji awal:** pembatalan diterima, status tagihan menjadi CANCELLED, dan pembayaran tertinggal dengan status Menunggu. **Uji ulang setelah perbaikan:** ditolak dengan pesan "Tagihan yang masih memiliki pembayaran menunggu verifikasi tidak dapat dibatalkan…"; status tetap Belum Bayar. | Awal: Tidak Sesuai. Uji ulang: Sesuai | `test_bb06b_batalkan_tagihan_dengan_pembayaran_menunggu_verifikasi_ditolak` (`phpunit-blackbox-awal.txt` gagal, `phpunit-blackbox-uji-ulang.txt` lulus) | 25-12-2026 |
| BB-07 | Admin membuat tagihan untuk 2 kendaraan, membuka surat penagihan, menekan Mode Edit (Word), menambahkan teks "[SUNTINGAN UJI BB-07]", keluar dari mode edit, lalu menekan Cetak Tagihan → Ya, Cetak. | Surat memuat nama perusahaan, nomor tagihan, kedua nopol, dan total. Teks suntingan ada di area cetak saat `window.print` dipanggil dan muncul di tampilan cetak (PDF). Setelah cetak, halaman pindah ke kunjungan dan tagihan muncul di daftar On Going. | Sesuai | `test_bb07_cetak_surat_penagihan_data_terisi_dan_masuk_on_going`; `BB-07-1-surat-tagihan.png`, `BB-07-2-setelah-disunting.png`, `BB-07-3-tampilan-cetak.pdf`, `BB-07-4-on-going.png` | 25-12-2026 |
| BB-08 | Tagihan Rp 100.000: bayar Rp 40.000 lalu diverifikasi, bayar Rp 60.000 lalu diverifikasi. Pada tagihan lain dicatat Rp 150.000, kemudian dua pembayaran @Rp 70.000 diverifikasi berurutan. | Rp 40.000 menghasilkan Bayar Sebagian (sisa Rp 60.000). Rp 60.000 menghasilkan Lunas (sisa Rp 0). Rp 150.000 ditolak saat dicatat ("tidak boleh melebihi sisa tagihan"). Verifikasi Rp 70.000 kedua ditolak ("melebihi sisa tagihan"); pembayaran tetap Menunggu dan sisa tetap Rp 30.000. | Sesuai | `test_bb08_verifikasi_kurang_sama_lebih_dari_sisa_tagihan`; Selenium `test_09_verifikasi_pembayaran.py::test_sisa_tagihan_berkurang_hanya_oleh_pembayaran_terverifikasi` | 25-12-2026 |
| BB-09 | Pembayaran dicatat dengan bukti `bukti.jpg` 5.121 KB, lalu `bukti.gif` dan `bukti.docx`. Sebagai pembanding, JPG, PNG, dan PDF berukuran 5.000 KB. | JPG >5 MB, GIF, dan DOCX ditolak dengan error pada kolom bukti. Tidak ada pembayaran tersimpan. JPG, PNG, dan PDF ≤5 MB diterima (3 tersimpan). | Sesuai | `test_bb09_bukti_bayar_lebih_5mb_dan_format_lain_ditolak` | 25-12-2026 |
| BB-10 | Finance menolak pembayaran Rp 50.000 tanpa alasan, lalu dengan alasan "Nominal di bukti transfer tidak sesuai". | Tanpa alasan ditolak dengan pesan "Alasan penolakan wajib diisi." (status tetap Menunggu). Dengan alasan: status Ditolak, alasan tersimpan di riwayat verifikasi, sisa tagihan tetap Rp 100.000, terbayar Rp 0, status tagihan Belum Bayar. | Sesuai | `test_bb10_finance_menolak_pembayaran_dengan_alasan`; Selenium `test_09_verifikasi_pembayaran.py::test_tolak_pembayaran_wajib_alasan` | 25-12-2026 |
| BB-15 | Calon petugas mendaftar, mencoba login, lalu Super Admin mengaktifkan akun, kemudian calon petugas login lagi. | Pendaftaran berhasil dengan pesan "akan aktif setelah disetujui Super Admin"; akun nonaktif dengan peran petugas. Login sebelum aktif ditolak (tetap tamu). Setelah diaktifkan, login berhasil dan diarahkan ke dashboard. | Sesuai | `test_bb15_petugas_daftar_ditolak_sebelum_aktif_berhasil_sesudahnya`; Selenium `test_03…::test_akun_baru_belum_bisa_login`, `test_admin_mengaktifkan_akun_pendaftaran`, `test_petugas_terdaftar_bisa_login` | 25-12-2026 |
| BB-19 | Tagihan dicetak sehingga masuk On Going, lalu petugas memilih keterangan "Rusak Sementara" pada satu kendaraan, kemudian Admin membuka dashboard. | Keterangan tersimpan (respons `remarked: 1`, kolom remark = RUSAK_SEMENTARA). Dashboard menampilkan "Rusak Sementara" dengan jumlah 1 pada ringkasan keterangan kunjungan. | Sesuai | `test_bb19_keterangan_rusak_sementara_tersimpan_dan_terhitung_di_dashboard`; Selenium `test_08…::test_keterangan_per_kendaraan_tersimpan_otomatis` | 25-12-2026 |
| BB-21 | Petugas mencatat pembayaran Rp 125.000 untuk satu kendaraan menunggak (akhir berlaku 10-08-2026) lewat Rekap Pembayaran, dengan bukti foto. | Pembayaran tersimpan di riwayat pembayaran kendaraan. Akhir berlaku tetap 10-08-2026 dan status kendaraan tetap Tidak Lunas. | Sesuai | `test_bb21_catat_pembayaran_kendaraan_akhir_berlaku_tidak_berubah`; Selenium `test_10_rekap_pembayaran.py::test_catat_pembayaran_rekap` | 25-12-2026 |
| BB-22 | Super Admin menambah, mengubah, lalu menghapus cabang, perusahaan, jenis kendaraan, tarif, dan kendaraan. | Kelima aksi tambah, kelima aksi ubah, dan kelima aksi hapus berhasil dengan pesan sukses. Perubahan nama, tarif, dan nopol tersimpan. Data yang dihapus berstatus terhapus (soft delete). | Sesuai | `test_bb22_tambah_ubah_hapus_data_master`; Selenium `test_05_master_data.py` (15 tes tambah/ubah/hapus) | 25-12-2026 |
| BB-23 | Petugas login di browser A. Super Admin di browser B menonaktifkan akun petugas. Petugas membuka menu On Going di browser A. | Pada permintaan berikutnya, petugas langsung dikeluarkan ke halaman login dengan pesan "Akun Anda tidak aktif. Hubungi Super Admin.". | Sesuai | `test_bb23_pengguna_dinonaktifkan_langsung_keluar_dari_sesi`; `BB-23-1-petugas-login.png`, `BB-23-2-petugas-dikeluarkan.png` | 25-12-2026 |
| BB-24 | Data dummy dibuat (perusahaan, kendaraan, tagihan, pembayaran, kunjungan, dokumen, file). Admin, finance, dan petugas mencoba reset, lalu Super Admin melakukan reset. | Admin, finance, dan petugas ditolak (403) dan data tetap ada. Reset oleh Super Admin berhasil ("Seluruh data operasional berhasil di-reset menjadi 0."): 12 tabel operasional menjadi 0 baris dan folder foto/SPK kunjungan terhapus. Akun pengguna (4), peran (5), dan izin (55) tetap ada; cabang pada akun dikosongkan. | Sesuai | `test_bb24_reset_data_super_admin_dan_peran_lain_ditolak`; Selenium `test_13_reset_data.py` | 25-12-2026 |
| BB-25 | Petugas mengganti kata sandi dengan kata sandi lama yang salah, lalu dengan yang benar, kemudian logout dan login. | Kata sandi lama salah ditolak (error pada kolom kata sandi saat ini, sandi tidak berubah). Dengan sandi lama yang benar, penggantian berhasil. Login dengan sandi lama ditolak, login dengan sandi baru berhasil. | Sesuai | `test_bb25_ganti_sandi_lama_salah_lalu_benar`; Selenium `test_12_profil.py::test_ubah_sandi_salah_sandi_lama`, `test_ubah_sandi` | 25-12-2026 |

## Ringkasan

| Hasil | Uji awal | Uji ulang setelah perbaikan |
|---|---|---|
| Sesuai | 15 | 16 |
| Tidak Sesuai | 1 (BB-06b) | 0 |
| Belum diuji | 0 | 0 |
| **Total baris uji** | **16** | **16** |

BB-06 dipecah menjadi 06a dan 06b. Suite Selenium bawaan proyek juga dijalankan di database terpisah `iwkbu_selenium`, baik sebelum maupun sesudah perbaikan (lihat file `selenium-114-tes-*.txt`).

## Temuan uji awal

1. **BB-06b.** Tagihan yang punya pembayaran **menunggu verifikasi** masih bisa dibatalkan, dan pembayaran tersebut tertinggal pada tagihan yang sudah batal. Penyebabnya, `BillingService::cancelBilling` hanya memeriksa `paid_amount`, yang baru bertambah setelah verifikasi.
2. **Tagihan otomatis bergantung pada pengguna ber-ID 1.** Perintah `migrate:billings`, yang berjalan otomatis setelah eksekusi Excel, mengisi `generated_by = 1` secara tetap. Jika akun ber-ID 1 tidak ada, tagihan otomatis gagal terbentuk tanpa pesan error di layar, sementara dokumen tetap berstatus SYNCED. Hal ini terlihat saat seluruh file test dijalankan bersama.

## Perbaikan dan uji ulang

| Temuan | Perbaikan | Hasil uji ulang |
|---|---|---|
| BB-06b | `app/Services/Transaction/BillingService.php`: sebelum membatalkan, sistem menolak jika tagihan masih punya pembayaran berstatus Menunggu verifikasi. Pengguna diminta memverifikasi atau menolak pembayaran itu dulu. Aturan lama (pembayaran terverifikasi, sudah dicetak, atau sudah lunas) tetap berlaku. | Lulus (BB-06a dan BB-06b) |
| `generated_by = 1` | `app/Console/Commands/MigrateBillingsCommand.php`: penerbit tagihan otomatis diisi dengan pengguna yang menjalankan eksekusi, atau Super Admin pertama jika dijalankan tanpa login. ID tetap tidak dipakai lagi. | Lulus. Test baru `test_tagihan_otomatis_tetap_terbentuk_tanpa_akun_ber_id_1` menghapus akun ber-ID 1 lalu membuktikan tagihan tetap terbentuk. `test_pertanyaan1…` kini lulus saat dijalankan bersama seluruh test. |

Uji ulang seluruh kasus: **18 dari 18 test PHPUnit lulus** (223 assertion) di `iwkbu_blackbox`. Seluruh test proyek lainnya juga tetap lulus.

## Catatan lain

1. **BB-05** diuji dengan dua kiriman berurutan berkunci sama. Dua klik yang benar-benar bersamaan (paralel) tidak diuji terpisah.
2. **BB-23.** Petugas "langsung keluar" pada aksi atau pemuatan halaman berikutnya. Halaman yang sedang terbuka tidak tertutup sendiri sebelum ada aksi.
3. **BB-24.** File Excel yang pernah diunggah (`documents/`) dan bukti bayar (`payments/`, `rekap-pembayaran/`) tidak ikut terhapus dari penyimpanan saat reset. Lihat jawaban pertanyaan 2.

## Jawaban pertanyaan

### 1. Apakah tagihan terbentuk otomatis setelah data Excel dieksekusi?

**Ya.** Setelah tombol Eksekusi, job `SyncDocumentUploadJob` menyinkronkan perusahaan, jenis kendaraan, tarif, dan kendaraan. Setelah itu job memanggil `migrate:billings` (`app/Jobs/SyncDocumentUploadJob.php`, baris 77–79). Perintah tersebut bekerja sebagai berikut:

- Membuat **satu tagihan per perusahaan** yang berisi kendaraan aktif yang **belum lunas** (akhir berlaku sudah lewat) dan bertarif lebih dari 0.
- Nominal per kendaraan = bulan menunggak × tarif, minimal 1 bulan.
- Menghapus lalu membuat ulang tagihan hasil migrasi sebelumnya, **kecuali** tagihan yang sudah ditindaklanjuti (sudah dicetak/On Going, punya pembayaran, invoice, atau rekap pembayaran).
- Melewati perusahaan yang tagihannya sedang On Going atau masih aktif dan sudah punya pembayaran.

Dibuktikan dengan `test_pertanyaan1_tagihan_otomatis_setelah_excel_dieksekusi`. Excel dummy berisi 3 kendaraan satu perusahaan: 2 menunggak dan 1 lunas (akhir berlaku 2027). Hasilnya 1 tagihan berisi 2 kendaraan menunggak dengan total Rp 200.000 = (5 + 3 bulan) × Rp 25.000. Kendaraan yang lunas tidak ikut, dan penerbit tagihan tercatat sebagai Super Admin yang mengeksekusi.

### 2. Data apa saja yang terhapus dan yang tetap ada saat reset?

Berdasarkan kode `DocumentUploadController::reset` dan dibuktikan dengan BB-24:

| Terhapus | Tetap ada |
|---|---|
| Perusahaan, cabang, jenis kendaraan, tarif, kendaraan | Akun pengguna (kolom cabang dikosongkan) |
| Tagihan dan rincian tagihan, invoice dan rinciannya | Peran (role) dan izin (permission), termasuk pemberian peran ke pengguna |
| Pembayaran, rincian pembayaran, riwayat verifikasi pembayaran, rekap pembayaran per kendaraan (ikut terhapus karena relasi) | Pengaturan aplikasi (settings) |
| Kunjungan, keterangan kendaraan per kunjungan, foto kunjungan | Log audit, notifikasi, log impor (`import_logs`, `import_log_details`) |
| Dokumen upload dan baris datanya, penomoran (counters) | Sesi, token reset sandi, cache, dan antrean job |
| File SPK bertanda tangan dan foto kunjungan (folder `visits/`) | File Excel yang pernah diunggah (`documents/`), file bukti bayar (`payments/` dan `rekap-pembayaran/`) |

Reset hanya bisa dilakukan Super Admin. Admin, finance, dan petugas mendapat 403 dan data mereka tidak berubah.

## Cara menjalankan ulang

```bash
createdb iwkbu_blackbox
DB_CONNECTION=pgsql DB_DATABASE=iwkbu_blackbox DB_HOST=127.0.0.1 php artisan test tests/Feature/BlackboxTest.php
dropdb iwkbu_blackbox
tests/Selenium/run.sh     # suite browser 114 tes, memakai database iwkbu_selenium yang dibuat dan dihapus otomatis
```
