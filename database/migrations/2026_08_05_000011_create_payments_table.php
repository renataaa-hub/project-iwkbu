<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel payments menyimpan data pembayaran.
     * Satu billing bisa memiliki banyak payment (pembayaran parsial).
     * Status: PENDING, VERIFIED, REJECTED (menggunakan Enum di aplikasi).
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('billing_id')->comment('FK ke billings');
            $table->string('payment_number', 30)->unique()->comment('Nomor pembayaran otomatis');
            $table->date('payment_date')->comment('Tanggal pembayaran');
            $table->decimal('amount', 15, 2)->comment('Jumlah pembayaran');
            $table->string('payment_method', 20)->comment('TRANSFER, CASH, CHECK');
            $table->string('bank_name', 100)->nullable()->comment('Nama bank pengirim');
            $table->string('account_number', 30)->nullable()->comment('Nomor rekening pengirim');
            $table->string('account_name', 100)->nullable()->comment('Nama pemilik rekening');
            $table->string('reference_number', 50)->nullable()->comment('Nomor referensi/bukti transfer');
            $table->string('proof_file')->nullable()->comment('Path file bukti bayar');
            $table->string('status', 20)->default('PENDING')->comment('PENDING, VERIFIED, REJECTED');
            $table->unsignedBigInteger('created_by')->nullable()->comment('FK ke users (operator input)');
            $table->text('notes')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('billing_id')
                ->references('id')
                ->on('billings')
                ->onUpdate('cascade')
                ->onDelete('restrict');

            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->onUpdate('cascade')
                ->onDelete('set null');

            $table->index('billing_id');
            $table->index('status');
            $table->index('payment_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
