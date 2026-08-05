<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel vehicles menyimpan data kendaraan angkutan umum.
     * Ini adalah tabel utama yang menjadi basis generate tagihan.
     * Setiap kendaraan terhubung ke: perusahaan, jenis kendaraan, tarif, dan loket.
     *
     * Optimasi index:
     * - plate_number: unique, pencarian paling sering
     * - (company_id, is_active): composite untuk generate tagihan per perusahaan
     * - counter_id: filter per loket
     */
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->comment('FK ke companies');
            $table->unsignedBigInteger('vehicle_type_id')->comment('FK ke vehicle_types');
            $table->unsignedBigInteger('tariff_id')->comment('FK ke tariffs');
            $table->unsignedBigInteger('counter_id')->comment('FK ke counters');
            $table->string('plate_number', 20)->unique()->comment('Nomor polisi kendaraan');
            $table->string('route', 200)->nullable()->comment('Trayek kendaraan');
            $table->date('registration_date')->nullable()->comment('Tanggal pendaftaran');
            $table->date('expiry_date')->nullable()->comment('Tanggal berakhir');
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('company_id')
                ->references('id')
                ->on('companies')
                ->onUpdate('cascade')
                ->onDelete('restrict');

            $table->foreign('vehicle_type_id')
                ->references('id')
                ->on('vehicle_types')
                ->onUpdate('cascade')
                ->onDelete('restrict');

            $table->foreign('tariff_id')
                ->references('id')
                ->on('tariffs')
                ->onUpdate('cascade')
                ->onDelete('restrict');

            $table->foreign('counter_id')
                ->references('id')
                ->on('counters')
                ->onUpdate('cascade')
                ->onDelete('restrict');

            $table->index(['company_id', 'is_active']);
            $table->index('counter_id');
            $table->index('vehicle_type_id');
            $table->index('tariff_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
