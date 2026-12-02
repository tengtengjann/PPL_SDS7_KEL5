<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations — Fitur F-11: Tantangan Skenario Energi (PBI-031, PBI-032, PBI-033).
     */
    public function up(): void
    {
        // 1. Tabel studi kasus skenario energi (dikelola oleh Organisasi SRE)
        Schema::create('energy_scenarios', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category');
            $table->text('description');
            $table->boolean('is_published')->default(false)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 2. Tabel pilihan solusi untuk setiap studi kasus (1 solusi benar + penjelasan per pilihan)
        Schema::create('energy_scenario_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('energy_scenario_id')->constrained('energy_scenarios')->cascadeOnDelete();
            $table->string('option_label', 10);
            $table->text('option_text');
            $table->boolean('is_correct')->default(false);
            $table->text('explanation');
            $table->timestamps();
        });

        // 3. Tabel riwayat pengerjaan & jawaban mahasiswa per studi kasus
        Schema::create('energy_scenario_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('energy_scenario_id')->constrained('energy_scenarios')->cascadeOnDelete();
            $table->foreignId('selected_option_id')->constrained('energy_scenario_options')->cascadeOnDelete();
            $table->boolean('is_correct')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'energy_scenario_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('energy_scenario_submissions');
        Schema::dropIfExists('energy_scenario_options');
        Schema::dropIfExists('energy_scenarios');
    }
};
