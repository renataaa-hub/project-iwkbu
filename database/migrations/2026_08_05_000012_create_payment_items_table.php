<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel payment_items menyimpan detail pembayaran per billing item.
     * Diperlukan karena pembayaran bisa parsial (hanya sebagian kendaraan).
     */
    public function up(): void
    {
        Schema::create('payment_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_id')->comment('FK ke payments');
            $table->unsignedBigInteger('billing_item_id')->comment('FK ke billing_items');
            $table->decimal('amount', 15, 2)->comment('Nominal pembayaran untuk item ini');
            $table->timestamps();

            $table->foreign('payment_id')
                ->references('id')
                ->on('payments')
                ->onUpdate('cascade')
                ->onDelete('cascade');

            $table->foreign('billing_item_id')
                ->references('id')
                ->on('billing_items')
                ->onUpdate('cascade')
                ->onDelete('restrict');

            $table->index('payment_id');
            $table->index('billing_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_items');
    }
};
