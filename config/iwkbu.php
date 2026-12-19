<?php

/**
 * Konfigurasi aplikasi IWKBU.
 * Semua nilai yang bisa berubah tanpa mengubah kode disimpan di sini.
 * Nilai default bisa di-override melalui tabel settings.
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Billing Configuration
    |--------------------------------------------------------------------------
    */

    'billing' => [
        // Prefix untuk nomor tagihan
        'number_prefix' => 'BIL',

        // Prefix untuk nomor invoice
        'invoice_prefix' => 'INV',

        // Prefix untuk nomor pembayaran
        'payment_prefix' => 'PAY',

        // Jumlah hari jatuh tempo invoice dari tanggal terbit
        'due_days' => 30,

        // Format nomor invoice: {PREFIX}/{YEAR}/{MONTH}/{SEQUENCE}
        'invoice_format' => '{PREFIX}/{YEAR}/{MONTH}/{SEQUENCE}',

        // Panjang sequence number (zero-padded)
        'sequence_length' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Upload Configuration
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | Kunjungan Penagihan (On Going / Data Selesai)
    |--------------------------------------------------------------------------
    */

    'visit' => [
        // Zona waktu untuk tampilan & cap waktu foto (data tetap disimpan dalam UTC)
        'timezone' => 'Asia/Jakarta',
        'timezone_label' => 'WIB',

        // Kota penerbitan surat
        'letter_city' => 'Surabaya',

        // Ukuran maksimum file (KB)
        'max_photo_size' => 10240,
        'max_signed_letter_size' => 10240,

        // Sisi terpanjang foto setelah diberi cap (px)
        'photo_max_dimension' => 1600,
    ],

        'upload' => [
        // Maksimum ukuran file upload (MB)
        'max_file_size' => 5,

        // Ekstensi file yang diizinkan untuk bukti bayar
        'payment_proof_extensions' => ['jpg', 'jpeg', 'png', 'pdf'],

        // Ekstensi file yang diizinkan untuk import
        'import_extensions' => ['xlsx', 'xls'],

        // Disk penyimpanan
        'disk' => 'local',
    ],

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    */

    'pagination' => [
        // Jumlah item per halaman default
        'per_page' => 15,

        // Jumlah item per halaman untuk DataTables
        'datatable_per_page' => 25,
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit Log
    |--------------------------------------------------------------------------
    */

    'audit' => [
        // Berapa hari audit log disimpan (0 = selamanya)
        'retention_days' => 365,
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue Configuration
    |--------------------------------------------------------------------------
    */

    'queue' => [
        // Queue name untuk generate PDF
        'pdf' => 'pdf-generation',

        // Queue name untuk import Excel
        'import' => 'excel-import',

        // Queue name untuk notifikasi
        'notification' => 'notifications',
    ],

];
