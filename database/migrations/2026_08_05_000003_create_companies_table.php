<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel companies menyimpan data perusahaan angkutan umum.
     * Setiap perusahaan memiliki banyak kendaraan.
     * NPWP bersifat nullable karena tidak semua perusahaan memilikinya.
     */
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique()->comment('Kode unik perusahaan');
            $table->string('name', 200)->comment('Nama perusahaan');
            $table->text('address')->nullable();
            $table->string('npwp', 30)->nullable()->comment('NPWP perusahaan');
            $table->string('phone', 20)->nullable();
            $table->string('email', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();

            $table->index('is_active');
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
