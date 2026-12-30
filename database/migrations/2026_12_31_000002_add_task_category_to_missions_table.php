<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan kolom task_category (opsional) pada tabel missions agar misi materi
     * dapat difilter berdasarkan kategori tertentu (misal: Energi Surya).
     */
    public function up(): void
    {
        if (!Schema::hasColumn('missions', 'task_category')) {
            Schema::table('missions', function (Blueprint $table) {
                $table->string('task_category', 100)->nullable()->after('task_type');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('missions', 'task_category')) {
            Schema::table('missions', function (Blueprint $table) {
                $table->dropColumn('task_category');
            });
        }
    }
};
