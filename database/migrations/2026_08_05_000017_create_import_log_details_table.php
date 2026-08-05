<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel import_log_details menyimpan detail per baris import.
     * Setiap baris Excel yang gagal akan dicatat error-nya.
     * row_data menggunakan jsonb untuk menyimpan data baris asli.
     */
    public function up(): void
    {
        Schema::create('import_log_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('import_log_id')->comment('FK ke import_logs');
            $table->integer('row_number')->comment('Nomor baris di file Excel');
            $table->jsonb('row_data')->nullable()->comment('Data mentah baris');
            $table->string('status', 20)->comment('SUCCESS, FAILED, SKIPPED');
            $table->text('error_message')->nullable()->comment('Pesan error jika gagal');
            $table->timestamps();

            $table->foreign('import_log_id')
                ->references('id')
                ->on('import_logs')
                ->onUpdate('cascade')
                ->onDelete('cascade');

            $table->index('import_log_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_log_details');
    }
};
