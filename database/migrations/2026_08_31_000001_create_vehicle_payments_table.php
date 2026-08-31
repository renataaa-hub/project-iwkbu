<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel vehicle_payments menyimpan rekap pembayaran per kendaraan secara manual.
     * Berbeda dari tabel payments yang terkait billing, tabel ini langsung
     * terhubung ke kendaraan dan digunakan untuk fitur Rekap Pembayaran.
     * Status pembayaran langsung diupdate ke kendaraan tanpa proses verifikasi.
     */
    public function up(): void
    {
        Schema::create('vehicle_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vehicle_id')->comment('FK ke vehicles');
            $table->unsignedBigInteger('billing_id')->nullable()->comment('FK ke billings jika ada tagihan terkait');
            $table->date('payment_date')->comment('Tanggal pembayaran');
            $table->string('proof_file')->comment('Path file bukti foto pembayaran (wajib)');
            $table->decimal('amount', 15, 2)->nullable()->comment('Nominal pembayaran (opsional)');
            $table->text('notes')->nullable()->comment('Catatan tambahan');
            $table->unsignedBigInteger('created_by')->nullable()->comment('FK ke users (operator input)');
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('vehicle_id')
                ->references('id')
                ->on('vehicles')
                ->onUpdate('cascade')
                ->onDelete('restrict');

            $table->foreign('billing_id')
                ->references('id')
                ->on('billings')
                ->onUpdate('cascade')
                ->onDelete('set null');

            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->onUpdate('cascade')
                ->onDelete('set null');

            $table->index('vehicle_id');
            $table->index('billing_id');
            $table->index('payment_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_payments');
    }
};
