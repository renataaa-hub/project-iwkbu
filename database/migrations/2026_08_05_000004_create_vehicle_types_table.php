<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel vehicle_types menyimpan jenis/kategori kendaraan.
     * Digunakan untuk mengelompokkan kendaraan dan menentukan tarif.
     * Contoh: Bus Besar, Bus Sedang, Minibus, dll.
     */
    public function up(): void
    {
        Schema::create('vehicle_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique()->comment('Kode jenis kendaraan');
            $table->string('name', 100)->comment('Nama jenis kendaraan');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_types');
    }
};
