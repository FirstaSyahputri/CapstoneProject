<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Sama dengan hasil "php artisan make:notifications-table".
 * Jika Anda sudah menjalankan perintah itu, JANGAN pakai file ini (hapus salah satunya).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Tabel sudah ada (dibuat teman / migration sebelumnya): lewati agar tidak error.
        if (Schema::hasTable('notifications')) {
            return;
        }

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
