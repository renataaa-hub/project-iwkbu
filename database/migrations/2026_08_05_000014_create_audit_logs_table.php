<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel audit_logs menyimpan seluruh aktivitas pengguna.
     * Menggunakan jsonb untuk old_values dan new_values karena:
     * 1. Fleksibel untuk model apapun
     * 2. PostgreSQL memiliki indexing native untuk jsonb
     * 3. Bisa di-query secara efisien
     *
     * Tidak menggunakan soft delete karena audit log tidak boleh dihapus.
     */
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->comment('FK ke users, null untuk system');
            $table->string('action', 30)->comment('CREATE, UPDATE, DELETE, LOGIN, LOGOUT, GENERATE, VERIFY, etc.');
            $table->string('module', 50)->comment('Nama modul: billing, payment, vehicle, etc.');
            $table->string('model_type', 100)->nullable()->comment('FQCN model yang diubah');
            $table->unsignedBigInteger('model_id')->nullable()->comment('ID record yang diubah');
            $table->jsonb('old_values')->nullable()->comment('Data sebelum perubahan');
            $table->jsonb('new_values')->nullable()->comment('Data setelah perubahan');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->text('description')->nullable()->comment('Deskripsi aktivitas');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onUpdate('cascade')
                ->onDelete('set null');

            $table->index('user_id');
            $table->index(['model_type', 'model_id']);
            $table->index('action');
            $table->index('module');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
