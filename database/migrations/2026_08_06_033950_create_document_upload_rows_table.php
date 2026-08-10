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
        Schema::create('document_upload_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_upload_id')->constrained('document_uploads')->onDelete('cascade');
            $table->unsignedInteger('row_number');
            $table->string('nomor_polisi')->nullable();
            $table->string('status_kendaraan')->nullable();
            $table->string('kode_po')->nullable();
            $table->string('nama_po')->nullable();
            $table->string('formula')->nullable();
            $table->decimal('tarif', 15, 2)->nullable();
            $table->string('jenis_kendaraan')->nullable();
            $table->date('tanggal_transaksi_terakhir')->nullable();
            $table->string('loket')->nullable();
            $table->date('mulai_berlaku')->nullable();
            $table->date('akhir_berlaku')->nullable();
            $table->string('status_lunas_iwkbu')->nullable();
            $table->integer('jmlh_bulan_menunggak')->nullable();
            $table->decimal('jmlh_rp_menunggak', 15, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_upload_rows');
    }
};
