<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('billings', function (Blueprint $table) {
            $table->dropUnique('billings_company_period_unique');
            $table->dropIndex(['billing_year', 'billing_month']);
            $table->dropColumn(['billing_year', 'billing_month']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('billings', function (Blueprint $table) {
            $table->integer('billing_year')->comment('Tahun tagihan');
            $table->integer('billing_month')->comment('Bulan tagihan (1-12)');
            $table->unique(['company_id', 'billing_year', 'billing_month'], 'billings_company_period_unique');
            $table->index(['billing_year', 'billing_month']);
        });
    }
};
