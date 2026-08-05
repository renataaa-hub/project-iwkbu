<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel tariffs menyimpan tarif IWKBU berdasarkan jenis kendaraan.
     * Mendukung tarif berjenjang berdasarkan waktu (effective_date & end_date).
     * Satu jenis kendaraan bisa memiliki beberapa tarif di periode berbeda.
     */
    public function up(): void
    {
        Schema::create('tariffs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vehicle_type_id')->comment('FK ke vehicle_types');
            $table->string('code', 20)->unique()->comment('Kode tarif');
            $table->string('name', 100)->comment('Nama/deskripsi tarif');
            $table->decimal('amount', 15, 2)->comment('Nominal tarif dalam Rupiah');
            $table->date('effective_date')->comment('Tanggal mulai berlaku');
            $table->date('end_date')->nullable()->comment('Tanggal berakhir, null = masih berlaku');
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('vehicle_type_id')
                ->references('id')
                ->on('vehicle_types')
                ->onUpdate('cascade')
                ->onDelete('restrict');

            $table->index('vehicle_type_id');
            $table->index('is_active');
            $table->index(['effective_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tariffs');
    }
};
