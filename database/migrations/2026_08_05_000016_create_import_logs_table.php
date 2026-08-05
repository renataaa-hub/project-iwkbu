<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel import_logs menyimpan header log import Excel.
     * Mencatat summary: total rows, success, failed, skipped.
     */
    public function up(): void
    {
        Schema::create('import_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->comment('FK ke users');
            $table->string('type', 30)->comment('COMPANY, VEHICLE, TARIFF, PAYMENT');
            $table->string('filename')->comment('Path file yang diupload');
            $table->string('original_filename')->comment('Nama file asli');
            $table->integer('total_rows')->default(0);
            $table->integer('success_rows')->default(0);
            $table->integer('failed_rows')->default(0);
            $table->integer('skipped_rows')->default(0);
            $table->string('status', 20)->default('PROCESSING')->comment('PROCESSING, COMPLETED, FAILED');
            $table->text('error_summary')->nullable();
            $table->timestamps();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onUpdate('cascade')
                ->onDelete('cascade');

            $table->index('user_id');
            $table->index('type');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_logs');
    }
};
