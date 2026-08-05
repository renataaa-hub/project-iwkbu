<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel invoices menyimpan dokumen invoice resmi.
     * Dipisahkan dari billings karena invoice adalah dokumen formal
     * yang memiliki lifecycle tersendiri (nomor tidak boleh berubah).
     *
     * Format invoice_number: INV/{TAHUN}/{BULAN}/{NOMOR}
     */
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('billing_id')->comment('FK ke billings');
            $table->string('invoice_number', 30)->unique()->comment('Nomor invoice: INV/YYYY/MM/SEQ');
            $table->date('invoice_date')->comment('Tanggal terbit invoice');
            $table->date('due_date')->comment('Tanggal jatuh tempo');
            $table->decimal('total_amount', 15, 2)->comment('Total amount invoice');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('generated_by')->nullable()->comment('FK ke users');
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('billing_id')
                ->references('id')
                ->on('billings')
                ->onUpdate('cascade')
                ->onDelete('restrict');

            $table->foreign('generated_by')
                ->references('id')
                ->on('users')
                ->onUpdate('cascade')
                ->onDelete('set null');

            $table->index('billing_id');
            $table->index('invoice_date');
            $table->index('due_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
