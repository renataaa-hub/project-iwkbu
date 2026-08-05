<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel notifications menyimpan notifikasi in-app.
     * Menggunakan UUID sebagai primary key sesuai konvensi Laravel Notification.
     * Channel mendukung: DATABASE, EMAIL, WHATSAPP, PUSH (extensible).
     */
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('user_id')->comment('FK ke users');
            $table->string('type', 100)->comment('Tipe notifikasi (class name)');
            $table->string('channel', 20)->default('DATABASE')->comment('Channel: DATABASE, EMAIL, WHATSAPP, PUSH');
            $table->string('title', 200)->comment('Judul notifikasi');
            $table->text('message')->nullable()->comment('Isi pesan');
            $table->jsonb('data')->nullable()->comment('Data tambahan');
            $table->timestamp('read_at')->nullable()->comment('Waktu dibaca');
            $table->timestamp('sent_at')->nullable()->comment('Waktu dikirim');
            $table->timestamps();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onUpdate('cascade')
                ->onDelete('cascade');

            $table->index('user_id');
            $table->index('read_at');
            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
