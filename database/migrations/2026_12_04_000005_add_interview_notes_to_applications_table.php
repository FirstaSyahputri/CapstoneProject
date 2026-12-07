<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Menambah kolom catatan wawancara dan tipe pertemuan ke tabel applications,
 * HANYA jika kolomnya belum ada (aman di database yang sudah punya kolom ini).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('applications')) {
            return;
        }

        if (! Schema::hasColumn('applications', 'interview_notes')) {
            Schema::table('applications', function (Blueprint $table) {
                $table->text('interview_notes')->nullable();
            });
        }

        if (! Schema::hasColumn('applications', 'meeting_type')) {
            Schema::table('applications', function (Blueprint $table) {
                $table->string('meeting_type')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Sengaja kosong: kolom ini bagian dari tabel kelompok, jangan dihapus.
    }
};
