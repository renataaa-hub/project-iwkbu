<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel billings menyimpan header tagihan per perusahaan per bulan.
     * Unique constraint pada (company_id, billing_year, billing_month) mencegah
     * duplikasi tagihan untuk perusahaan yang sama di bulan yang sama.
     *
     * Status: UNPAID, PARTIAL, PAID, CANCELLED (menggunakan Enum di aplikasi).
     */
    public function up(): void
    {
        Schema::create('billings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->comment('FK ke companies');
            $table->string('billing_number', 30)->unique()->comment('Nomor tagihan otomatis');
            $table->integer('billing_year')->comment('Tahun tagihan');
            $table->integer('billing_month')->comment('Bulan tagihan (1-12)');
            $table->decimal('total_amount', 15, 2)->default(0)->comment('Total nominal tagihan');
            $table->decimal('paid_amount', 15, 2)->default(0)->comment('Total yang sudah dibayar');
            $table->decimal('outstanding_amount', 15, 2)->default(0)->comment('Sisa tagihan');
            $table->string('status', 20)->default('UNPAID')->comment('UNPAID, PARTIAL, PAID, CANCELLED');
            $table->unsignedBigInteger('generated_by')->nullable()->comment('FK ke users');
            $table->timestamp('generated_at')->nullable()->comment('Waktu generate tagihan');
            $table->text('notes')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('company_id')
                ->references('id')
                ->on('companies')
                ->onUpdate('cascade')
                ->onDelete('restrict');

            $table->foreign('generated_by')
                ->references('id')
                ->on('users')
                ->onUpdate('cascade')
                ->onDelete('set null');

            $table->unique(['company_id', 'billing_year', 'billing_month'], 'billings_company_period_unique');
            $table->index('status');
            $table->index(['billing_year', 'billing_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billings');
    }
};
