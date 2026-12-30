<?php

namespace Tests\Feature;

use App\Models\EnergyScenario;
use App\Models\Material;
use App\Models\Mission;
use App\Models\Quiz;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MissionLogicFixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_active_missions_match_available_website_features_and_have_no_checklist(): void
    {
        $missions = Mission::active()->orderBy('id')->get();
        $this->assertCount(3, $missions);

        $m1 = $missions[0];
        $this->assertSame('Pelajari Modul Dasar PLTS Fotovoltaik', $m1->title);
        $this->assertSame('material', $m1->task_type);
        $this->assertSame('Energi Surya', $m1->task_category);
        $this->assertSame(1, $m1->target_count);

        $m2 = $missions[1];
        $this->assertSame('Uji Pemahaman Energi Angin', $m2->title);
        $this->assertSame('quiz', $m2->task_type);
        $this->assertSame(3, $m2->target_count);

        $m3 = $missions[2];
        $this->assertSame('Tantangan Skenario Energi', $m3->title);
        $this->assertSame('scenario', $m3->task_type);
        $this->assertSame(1, $m3->target_count);

        // Tidak boleh ada teks checklist pada halaman misi
        $response = $this->get(route('missions.index'));
        $response->assertStatus(200);
        $response->assertDontSee('checklist', false);
        $response->assertDontSee('Centang checklist');
    }

    public function test_newly_registered_student_starts_at_zero_percent_for_all_missions(): void
    {
        $this->post(route('register.post'), [
            'name' => 'Mahasiswa Baru',
            'email' => 'baru@student.ac.id',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertRedirect(route('home'));

        $newUser = User::where('email', 'baru@student.ac.id')->firstOrFail();
        $this->assertSame(0, (int) $newUser->xp);
        $this->assertSame(0, DB::table('mission_user')->where('user_id', $newUser->id)->count());

        $response = $this->actingAs($newUser)->get(route('missions.index'));
        $response->assertStatus(200);
        $response->assertSee('0 / 3 Misi Selesai (0%)');
        $response->assertSee('Belum Dimulai');
        $response->assertSee('Progres: 0/1');
        $response->assertSee('Progres: 0/3');
        $response->assertDontSee('Syarat Terpenuhi');
        $response->assertDontSee('XP Telah Diklaim');

        // Klaim paksa sebelum syarat terpenuhi harus ditolak pada semua misi
        foreach (Mission::active()->get() as $mission) {
            $this->actingAs($newUser)
                ->post(route('missions.claim', $mission->id))
                ->assertRedirect(route('missions.index'))
                ->assertSessionHas('error');
        }

        $this->assertSame(0, (int) $newUser->fresh()->xp);
    }

    public function test_completing_wrong_category_material_does_not_progress_solar_mission(): void
    {
        $student = User::create([
            'name' => 'Uji Kategori',
            'email' => 'kategori@student.ac.id',
            'password' => Hash::make('Password123'),
            'role' => 'mahasiswa',
            'xp' => 0,
        ]);

        $waterMaterial = Material::where('category', 'Energi Air')->firstOrFail();

        $this->actingAs($student)
            ->post(route('materials.complete', $waterMaterial->id))
            ->assertRedirect(route('materials.show', $waterMaterial->id));

        // Tidak boleh ada progres misi karena materi bukan Energi Surya
        $this->assertSame(0, DB::table('mission_user')->where('user_id', $student->id)->count());

        // Sekarang selesaikan materi Energi Surya -> hanya misi Energi Surya yang menjadi 1/1
        $solarMaterial = Material::where('category', 'Energi Surya')->firstOrFail();
        $this->actingAs($student)
            ->post(route('materials.complete', $solarMaterial->id))
            ->assertRedirect(route('materials.show', $solarMaterial->id));

        $solarMission = Mission::where('task_type', 'material')->where('task_category', 'Energi Surya')->firstOrFail();
        $quizMission = Mission::where('task_type', 'quiz')->firstOrFail();
        $scenarioMission = Mission::where('task_type', 'scenario')->firstOrFail();

        $this->assertDatabaseHas('mission_user', [
            'user_id' => $student->id,
            'mission_id' => $solarMission->id,
            'current_progress' => 1,
            'is_completed' => false,
            'xp_claimed' => false,
        ]);
        $this->assertDatabaseMissing('mission_user', [
            'user_id' => $student->id,
            'mission_id' => $quizMission->id,
        ]);
        $this->assertDatabaseMissing('mission_user', [
            'user_id' => $student->id,
            'mission_id' => $scenarioMission->id,
        ]);
    }

    public function test_quiz_zero_correct_gives_zero_progress_and_scenario_updates_mission_three(): void
    {
        $student = User::create([
            'name' => 'Uji Kuis Skenario',
            'email' => 'kuis.skenario@student.ac.id',
            'password' => Hash::make('Password123'),
            'role' => 'mahasiswa',
            'xp' => 0,
        ]);

        // 1. Jawab semua soal kuis SALAH -> progres misi kuis tetap 0
        $quiz = Quiz::with('questions')->has('questions')->firstOrFail();
        $wrongAnswers = [];
        foreach ($quiz->questions as $q) {
            $wrongAnswers[$q->id] = $q->answer === 'A' ? 'B' : 'A';
        }

        $this->actingAs($student)
            ->post(route('quiz.submit', $quiz->id), ['answers' => $wrongAnswers])
            ->assertStatus(200);

        $quizMission = Mission::where('task_type', 'quiz')->firstOrFail();
        $this->assertDatabaseMissing('mission_user', [
            'user_id' => $student->id,
            'mission_id' => $quizMission->id,
        ]);

        // 2. Jawab 3+ soal BENAR -> misi kuis mencapai 3/3 (Syarat Terpenuhi)
        $correctAnswers = [];
        foreach ($quiz->questions as $q) {
            $correctAnswers[$q->id] = $q->answer;
        }
        $this->actingAs($student)
            ->post(route('quiz.submit', $quiz->id), ['answers' => $correctAnswers])
            ->assertStatus(200);

        $this->assertDatabaseHas('mission_user', [
            'user_id' => $student->id,
            'mission_id' => $quizMission->id,
            'current_progress' => 3,
            'is_completed' => false,
            'xp_claimed' => false,
        ]);

        // 3. Selesaikan 1 studi kasus Tantangan Skenario Energi -> misi 3 mencapai 1/1
        $scenario = EnergyScenario::create([
            'title' => 'Studi Kasus PLTS Pulau Kecil',
            'category' => 'Energi Surya',
            'description' => 'Pulau kecil membutuhkan pasokan listrik bersih 24 jam.',
            'is_published' => true,
        ]);
        $optA = $scenario->options()->create([
            'option_label' => 'A',
            'option_text' => 'PLTS + Baterai Hybrid',
            'is_correct' => true,
            'explanation' => 'Solusi tepat untuk pulau kecil.',
        ]);
        $scenario->options()->create([
            'option_label' => 'B',
            'option_text' => 'Menambah genset diesel lama',
            'is_correct' => false,
            'explanation' => 'Kurang efisien dan beremisi tinggi.',
        ]);

        $this->actingAs($student)
            ->post(route('scenarios.submit', $scenario), ['selected_option_id' => $optA->id])
            ->assertRedirect();

        $scenarioMission = Mission::where('task_type', 'scenario')->firstOrFail();
        $this->assertDatabaseHas('mission_user', [
            'user_id' => $student->id,
            'mission_id' => $scenarioMission->id,
            'current_progress' => 1,
            'is_completed' => false,
            'xp_claimed' => false,
        ]);
    }

    public function test_two_students_have_isolated_mission_progress_and_xp(): void
    {
        // Akun A: melakukan seluruh aktivitas dan mengklaim XP misi 1 dan 3
        $studentA = User::create([
            'name' => 'Mahasiswa Aktif',
            'email' => 'aktif@student.ac.id',
            'password' => Hash::make('Password123'),
            'role' => 'mahasiswa',
            'xp' => 0,
        ]);

        // Akun B: akun baru yang belum melakukan aktivitas apa pun
        $studentB = User::create([
            'name' => 'Mahasiswa Baru B',
            'email' => 'barub@student.ac.id',
            'password' => Hash::make('Password123'),
            'role' => 'mahasiswa',
            'xp' => 0,
        ]);

        // Student A menyelesaikan materi Energi Surya
        $solarMaterial = Material::where('category', 'Energi Surya')->firstOrFail();
        $solarMission = Mission::where('task_type', 'material')->where('task_category', 'Energi Surya')->firstOrFail();

        $this->actingAs($studentA)->post(route('materials.complete', $solarMaterial->id));

        // Klaim XP misi 1 oleh Student A
        $this->actingAs($studentA)
            ->post(route('missions.claim', $solarMission->id))
            ->assertRedirect(route('missions.index'))
            ->assertSessionHas('success');

        $expectedXpA = $solarMission->xp_reward;
        $this->assertSame($expectedXpA, (int) $studentA->fresh()->xp);

        // Klaim ulang oleh Student A -> XP tidak bertambah
        $this->actingAs($studentA)
            ->post(route('missions.claim', $solarMission->id))
            ->assertRedirect(route('missions.index'))
            ->assertSessionHas('info');
        $this->assertSame($expectedXpA, (int) $studentA->fresh()->xp);

        // Pastikan Student A melihat status Selesai (1/3 = 33%)
        $pageA = $this->actingAs($studentA)->get(route('missions.index'));
        $pageA->assertStatus(200);
        $pageA->assertSee('1 / 3 Misi Selesai (33%)');
        $pageA->assertSee('Selesai');
        $pageA->assertSee('XP Telah Diklaim');
        $pageA->assertSee($expectedXpA . ' XP');

        // Pastikan Student B tetap 0%, Belum Dimulai semua, dan 0 XP (tidak terpengaruh Student A)
        $this->assertSame(0, (int) $studentB->fresh()->xp);
        $this->assertSame(0, DB::table('mission_user')->where('user_id', $studentB->id)->count());

        $pageB = $this->actingAs($studentB)->get(route('missions.index'));
        $pageB->assertStatus(200);
        $pageB->assertSee('0 / 3 Misi Selesai (0%)');
        $pageB->assertSee('Belum Dimulai');
        $pageB->assertDontSee('Syarat Terpenuhi');
        $pageB->assertDontSee('XP Telah Diklaim');
        $pageB->assertSee('0 XP');
    }
}
