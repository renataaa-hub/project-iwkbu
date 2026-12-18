<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kunjungan penagihan lapangan (tab "On Going" dan "Data Selesai").
 *
 * Satu tagihan yang sudah dicetak menjadi satu kunjungan. Petugas membuat
 * Surat Perintah Kerja (SPK), mengunggah kembali SPK yang sudah ditandatangani
 * dan distempel perusahaan, mengunggah foto kunjungan bergeolokasi, dan
 * memberi keterangan per kendaraan sebelum menandai kunjungan selesai.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('collection_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_id')->unique()->constrained('billings')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('status', 20)->default('ONGOING')->comment('ONGOING, COMPLETED');

            $table->timestamp('printed_at')->nullable()->comment('Waktu invoice dicetak');
            $table->foreignId('printed_by')->nullable()->constrained('users')->nullOnDelete();

            // Surat Perintah Kerja
            $table->string('letter_number', 100)->nullable()->comment('Nomor SPK');
            $table->date('letter_date')->nullable();
            $table->date('visit_date')->nullable()->comment('Tanggal rencana kunjungan');
            $table->json('officers')->nullable()->comment('Daftar petugas: [{name, nip, position}]');
            $table->text('letter_notes')->nullable()->comment('Uraian tugas tambahan');
            $table->string('signer_name')->nullable()->comment('Pejabat pemberi perintah');
            $table->string('signer_position')->nullable();
            $table->string('signer_nip', 50)->nullable();
            $table->foreignId('letter_created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('letter_created_at')->nullable();

            // SPK bertanda tangan & stempel basah
            $table->string('signed_letter_path')->nullable();
            $table->string('signed_letter_name')->nullable();
            $table->timestamp('signed_letter_uploaded_at')->nullable();
            $table->foreignId('signed_letter_uploaded_by')->nullable()->constrained('users')->nullOnDelete();

            // Penyelesaian
            $table->text('completion_notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();

            $table->softDeletes();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('collection_visit_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_visit_id')->constrained('collection_visits')->cascadeOnDelete();
            $table->string('file_path')->comment('Foto asli');
            $table->string('stamped_path')->nullable()->comment('Foto dengan cap waktu & koordinat');
            $table->string('original_name')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('accuracy', 10, 2)->nullable()->comment('Akurasi lokasi browser (meter)');
            $table->timestamp('taken_at')->nullable()->comment('Waktu foto diambil');
            $table->string('location_source', 20)->nullable()->comment('EXIF atau BROWSER');
            $table->string('caption')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('collection_visit_vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_visit_id')->constrained('collection_visits')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('billing_item_id')->nullable()->constrained('billing_items')->nullOnDelete();
            $table->string('plate_number', 20)->comment('Snapshot nomor polisi');
            $table->string('remark', 30)->nullable()->comment('SUDAH_BAYAR, RUSAK_SEMENTARA, CADANGAN, RUSAK_SELAMANYA, DIJUAL, UBAH_SIFAT');
            $table->text('notes')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['collection_visit_id', 'vehicle_id'], 'collection_visit_vehicles_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('collection_visit_vehicles');
        Schema::dropIfExists('collection_visit_photos');
        Schema::dropIfExists('collection_visits');
    }
};
