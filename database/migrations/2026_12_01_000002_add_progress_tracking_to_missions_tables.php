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
        Schema::table('missions', function (Blueprint $table) {
            if (!Schema::hasColumn('missions', 'task_type')) {
                $table->string('task_type')->default('material')->after('criteria');
            }
            if (!Schema::hasColumn('missions', 'target_count')) {
                $table->integer('target_count')->default(1)->after('task_type');
            }
        });

        Schema::table('mission_user', function (Blueprint $table) {
            if (!Schema::hasColumn('mission_user', 'current_progress')) {
                $table->integer('current_progress')->default(0)->after('mission_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mission_user', function (Blueprint $table) {
            if (Schema::hasColumn('mission_user', 'current_progress')) {
                $table->dropColumn('current_progress');
            }
        });

        Schema::table('missions', function (Blueprint $table) {
            $columns = array_filter(['task_type', 'target_count'], fn ($col) => Schema::hasColumn('missions', $col));
            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
