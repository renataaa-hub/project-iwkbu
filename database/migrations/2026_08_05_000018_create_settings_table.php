<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel settings menyimpan konfigurasi sistem yang bisa diubah
     * tanpa mengubah kode. Dikelompokkan (group) untuk organisasi.
     *
     * Contoh:
     * - billing.due_days = 30
     * - billing.invoice_prefix = INV
     * - upload.max_file_size = 5
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 50)->comment('Grup pengaturan: billing, upload, general');
            $table->string('key', 100)->unique()->comment('Key unik pengaturan');
            $table->text('value')->nullable()->comment('Nilai pengaturan');
            $table->string('type', 20)->default('string')->comment('Tipe data: string, integer, boolean, json');
            $table->string('description', 200)->nullable()->comment('Deskripsi pengaturan');
            $table->timestamps();

            $table->index('group');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
