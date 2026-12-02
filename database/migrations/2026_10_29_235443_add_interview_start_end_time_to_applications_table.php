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
        Schema::table('applications', function (Blueprint $table) {
            if (!Schema::hasColumn('applications', 'interview_start_time')) {
                $table->time('interview_start_time')->nullable();
            }

            if (!Schema::hasColumn('applications', 'interview_end_time')) {
                $table->time('interview_end_time')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            if (Schema::hasColumn('applications', 'interview_start_time')) {
                $table->dropColumn('interview_start_time');
            }

            if (Schema::hasColumn('applications', 'interview_end_time')) {
                $table->dropColumn('interview_end_time');
            }
        });
    }
};
