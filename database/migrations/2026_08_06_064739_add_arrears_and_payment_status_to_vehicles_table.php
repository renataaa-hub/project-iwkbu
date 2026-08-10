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
        Schema::table('vehicles', function (Blueprint $table) {
            $table->integer('arrears_months')->default(0)->after('expiry_date')->comment('Jumlah Bulan Menunggak');
            $table->string('payment_status')->nullable()->after('arrears_months')->comment('Status Lunas IWKBU');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['arrears_months', 'payment_status']);
        });
    }
};
