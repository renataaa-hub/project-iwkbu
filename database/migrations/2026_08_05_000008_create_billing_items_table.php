<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel billing_items menyimpan detail tagihan per kendaraan.
     * plate_number dan route disimpan sebagai snapshot agar data historis
     * tidak berubah ketika data kendaraan diupdate di kemudian hari.
     *
     * Unique constraint (billing_id, vehicle_id) mencegah duplikasi item.
     */
    public function up(): void
    {
        Schema::create('billing_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('billing_id')->comment('FK ke billings');
            $table->unsignedBigInteger('vehicle_id')->comment('FK ke vehicles');
            $table->string('plate_number', 20)->comment('Snapshot nomor polisi saat generate');
            $table->string('route', 200)->nullable()->comment('Snapshot trayek saat generate');
            $table->decimal('tariff_amount', 15, 2)->comment('Snapshot tarif saat generate');
            $table->string('status', 20)->default('UNPAID')->comment('UNPAID, PAID');
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('billing_id')
                ->references('id')
                ->on('billings')
                ->onUpdate('cascade')
                ->onDelete('cascade');

            $table->foreign('vehicle_id')
                ->references('id')
                ->on('vehicles')
                ->onUpdate('cascade')
                ->onDelete('restrict');

            $table->unique(['billing_id', 'vehicle_id'], 'billing_items_unique');
            $table->index('vehicle_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_items');
    }
};
