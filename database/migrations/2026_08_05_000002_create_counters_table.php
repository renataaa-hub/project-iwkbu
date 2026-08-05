<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel counters menyimpan data loket per cabang.
     * Setiap loket terhubung ke satu cabang (branch).
     * Kendaraan didaftarkan melalui loket tertentu.
     */
    public function up(): void
    {
        Schema::create('counters', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id')->comment('FK ke branches');
            $table->string('code', 20)->unique()->comment('Kode unik loket');
            $table->string('name', 100)->comment('Nama loket');
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('branch_id')
                ->references('id')
                ->on('branches')
                ->onUpdate('cascade')
                ->onDelete('restrict');

            $table->index('branch_id');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('counters');
    }
};
