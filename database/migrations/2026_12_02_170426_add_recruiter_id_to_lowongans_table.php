<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lowongans', function (Blueprint $table) {
            if (!Schema::hasColumn('lowongans', 'recruiter_id')) {
                $table->unsignedBigInteger('recruiter_id')->nullable()->after('id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lowongans', function (Blueprint $table) {
            if (Schema::hasColumn('lowongans', 'recruiter_id')) {
                $table->dropColumn('recruiter_id');
            }
        });
    }
};