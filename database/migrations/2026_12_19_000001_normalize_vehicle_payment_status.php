<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Kolom payment_status terisi teks rumus Excel (=IF(M2>=TODAY(),"LUNAS","TIDAK LUNAS")).
 * Ganti dengan hasil rumus itu sendiri: LUNAS jika akhir berlaku >= hari ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('vehicles')->update([
            'payment_status' => DB::raw("CASE WHEN expiry_date >= CURRENT_DATE THEN 'LUNAS' ELSE 'TIDAK LUNAS' END"),
        ]);
    }

    public function down(): void
    {
        // Teks rumus aslinya tidak perlu dikembalikan
    }
};
