<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Perbarui tabel missions sesuai spesifikasi F-07:
        // id, title, description, xp_reward, criteria, is_active, timestamps
        Schema::table('missions', function (Blueprint $table) {
            if (!Schema::hasColumn('missions', 'description')) {
                $table->text('description')->nullable()->after('title');
            }
            if (!Schema::hasColumn('missions', 'xp_reward')) {
                $table->integer('xp_reward')->default(0)->after('description');
            }
            if (!Schema::hasColumn('missions', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('criteria');
            }
        });

        // Migrasi data lama dari kolom xp ke xp_reward jika kolom xp masih ada
        if (Schema::hasColumn('missions', 'xp')) {
            DB::table('missions')->update([
                'xp_reward' => DB::raw('xp'),
            ]);

            Schema::table('missions', function (Blueprint $table) {
                $table->dropColumn('xp');
            });
        }

        // Tabel pelacakan penyelesaian misi per pengguna (mission_user)
        if (!Schema::hasTable('mission_user')) {
            Schema::create('mission_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('mission_id')->constrained('missions')->cascadeOnDelete();
                $table->boolean('is_completed')->default(false);
                $table->boolean('xp_claimed')->default(false);
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'mission_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mission_user');

        Schema::table('missions', function (Blueprint $table) {
            if (!Schema::hasColumn('missions', 'xp')) {
                $table->integer('xp')->default(0)->after('title');
            }
        });

        if (Schema::hasColumn('missions', 'xp_reward')) {
            DB::table('missions')->update([
                'xp' => DB::raw('xp_reward'),
            ]);

            Schema::table('missions', function (Blueprint $table) {
                $table->dropColumn(['description', 'xp_reward', 'is_active']);
            });
        }
    }
};
