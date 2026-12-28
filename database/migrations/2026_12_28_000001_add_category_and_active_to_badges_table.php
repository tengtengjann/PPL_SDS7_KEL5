<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom category dan is_active pada tabel badges (F-09: PBI-025, PBI-026, PBI-027).
     * Kompatibel dengan MySQL dan SQLite serta aman dijalankan ulang.
     */
    public function up(): void
    {
        Schema::table('badges', function (Blueprint $table) {
            if (!Schema::hasColumn('badges', 'category')) {
                $table->string('category', 100)->default('Umum')->after('description');
            }
            if (!Schema::hasColumn('badges', 'is_active')) {
                $table->boolean('is_active')->default(true)->index()->after('criteria_value');
            }
        });

        // Backfill kategori pada data badge lama berdasarkan criteria_type
        if (Schema::hasColumn('badges', 'category')) {
            DB::table('badges')
                ->where('criteria_type', 'modules_completed')
                ->where('category', 'Umum')
                ->update(['category' => 'Materi']);

            DB::table('badges')
                ->whereIn('criteria_type', ['quizzes_passed', 'quiz_min_score'])
                ->where('category', 'Umum')
                ->update(['category' => 'Kuis']);

            DB::table('badges')
                ->whereIn('criteria_type', ['scenarios_completed', 'scenarios_correct'])
                ->where('category', 'Umum')
                ->update(['category' => 'Tantangan Energi']);

            DB::table('badges')
                ->where('criteria_type', 'missions_completed')
                ->where('category', 'Umum')
                ->update(['category' => 'Misi Harian']);

            DB::table('badges')
                ->where('criteria_type', 'xp_reached')
                ->where('category', 'Umum')
                ->update(['category' => 'XP & Level']);
        }
    }

    /**
     * Rollback kolom tambahan pada tabel badges.
     */
    public function down(): void
    {
        Schema::table('badges', function (Blueprint $table) {
            if (Schema::hasColumn('badges', 'is_active')) {
                $table->dropIndex(['is_active']);
                $table->dropColumn('is_active');
            }
            if (Schema::hasColumn('badges', 'category')) {
                $table->dropColumn('category');
            }
        });
    }
};
