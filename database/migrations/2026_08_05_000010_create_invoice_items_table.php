<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel invoice_items menyimpan detail item invoice.
     * Setiap invoice item dipetakan ke satu billing item.
     * Data disnapshot dari billing_items untuk konsistensi dokumen.
     */
    public function up(): void
    {
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('invoice_id')->comment('FK ke invoices');
            $table->unsignedBigInteger('billing_item_id')->comment('FK ke billing_items');
            $table->string('plate_number', 20)->comment('Snapshot nomor polisi');
            $table->string('route', 200)->nullable()->comment('Snapshot trayek');
            $table->decimal('amount', 15, 2)->comment('Nominal tarif');
            $table->timestamps();

            $table->foreign('invoice_id')
                ->references('id')
                ->on('invoices')
                ->onUpdate('cascade')
                ->onDelete('cascade');

            $table->foreign('billing_item_id')
                ->references('id')
                ->on('billing_items')
                ->onUpdate('cascade')
                ->onDelete('restrict');

            $table->index('invoice_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};
