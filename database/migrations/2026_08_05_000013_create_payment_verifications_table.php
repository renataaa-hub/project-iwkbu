<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel payment_verifications menyimpan log verifikasi pembayaran.
     * Satu pembayaran bisa diverifikasi beberapa kali (reject lalu resubmit).
     * Alasan penolakan wajib diisi saat reject.
     */
    public function up(): void
    {
        Schema::create('payment_verifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_id')->comment('FK ke payments');
            $table->string('status', 20)->comment('VERIFIED, REJECTED');
            $table->text('rejection_reason')->nullable()->comment('Alasan penolakan');
            $table->unsignedBigInteger('verified_by')->nullable()->comment('FK ke users (finance)');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->foreign('payment_id')
                ->references('id')
                ->on('payments')
                ->onUpdate('cascade')
                ->onDelete('cascade');

            $table->foreign('verified_by')
                ->references('id')
                ->on('users')
                ->onUpdate('cascade')
                ->onDelete('set null');

            $table->index('payment_id');
            $table->index('verified_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_verifications');
    }
};
