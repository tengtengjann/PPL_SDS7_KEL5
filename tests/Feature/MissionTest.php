<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Mission;
use App\Models\Quiz;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * PBI-019: Halaman /misi dapat diakses (status 200) dan menampilkan daftar misi harian
     * beserta deskripsi tugasnya dan indikator progres syarat (Progres: 0/target).
     */
    public function test_pbi_019_misi_page_is_accessible_and_displays_missions_with_descriptions(): void
    {
        $response = $this->get('/misi');

        $response->assertStatus(200);
        $response->assertSee('Misi Harian EnergiKita');
        $response->assertSee('Kerjakan Tugas');
        $response->assertDontSee('Simulasi Progres +1 (Mode Demo)');
        $response->assertSee(route('materials.index'));
        $response->assertSee(route('quizzes.index'));

        $missions = Mission::active()->get();
        $this->assertNotEmpty($missions);

        foreach ($missions as $mission) {
            $response->assertSee($mission->title);
            $response->assertSee($mission->description);
            $response->assertSee($mission->criteria);
            $response->assertSee('+' . $mission->xp_reward . ' XP');
            $response->assertSee('Progres: 0/' . $mission->target_count);
        }
    }

    /**
     * PBI-020 & PBI-021 (Validasi Syarat): Klaim XP ditolak jika syarat misi belum terpenuhi
     * (current_progress < target_count) dan XP pengguna tidak bertambah.
     */
    public function test_claim_is_rejected_when_mission_requirements_are_not_met(): void
    {
        $student = User::where('email', 'faris@student.ac.id')->firstOrFail();
        $mission = Mission::active()->where('target_count', '>', 1)->firstOrFail();
        $initialXp = (int) $student->xp;

        // 1. Coba klaim langsung saat progres masih 0 -> harus ditolak
        $response = $this->actingAs($student)
            ->post(route('missions.complete', $mission->id));

        $response->assertRedirect(route('missions.index'));
        $response->assertSessionHas('error', function ($message) {
            return str_contains($message, 'Syarat misi belum terpenuhi!');
        });

        $student->refresh();
        $this->assertSame($initialXp, (int) $student->xp);
        $this->assertDatabaseMissing('mission_user', [
            'user_id'      => $student->id,
            'mission_id'   => $mission->id,
            'is_completed' => true,
        ]);

        // 2. Progres baru sebagian (1/3) -> klaim tetap harus ditolak
        $this->actingAs($student)->post(route('missions.progress', $mission->id));

        $partialClaim = $this->actingAs($student)
            ->post(route('missions.complete', $mission->id));

        $partialClaim->assertRedirect(route('missions.index'));
        $partialClaim->assertSessionHas('error', function ($message) {
            return str_contains($message, 'Syarat misi belum terpenuhi!');
        });

        $student->refresh();
        $this->assertSame($initialXp, (int) $student->xp);
    }

    /**
     * PBI-020 & PBI-021 (Sukses Klaim & Cegah Klaim Ganda):
     * Jika syarat progres terpenuhi, klaim berhasil, status berubah menjadi Selesai,
     * XP bertambah tepat sekali, dan klaim ulang ditolak.
     */
    public function test_claim_succeeds_when_requirements_met_and_prevents_double_claim(): void
    {
        $student = User::where('email', 'faris@student.ac.id')->firstOrFail();
        $mission = Mission::active()->where('target_count', '>', 1)->firstOrFail();
        $initialXp = (int) $student->xp;

        // Penuhi progres hingga mencapai target_count
        for ($i = 0; $i < $mission->target_count; $i++) {
            $this->actingAs($student)
                ->post(route('missions.progress', $mission->id))
                ->assertRedirect(route('missions.index'));
        }

        // Pastikan status belum selesai dan XP belum bertambah sebelum tombol Klaim ditekan
        $student->refresh();
        $this->assertSame($initialXp, (int) $student->xp);
        $this->assertDatabaseHas('mission_user', [
            'user_id'          => $student->id,
            'mission_id'       => $mission->id,
            'current_progress' => $mission->target_count,
            'is_completed'     => false,
            'xp_claimed'       => false,
        ]);

        // 1. Klaim XP pertama kali -> berhasil
        $claimResponse = $this->actingAs($student)
            ->post(route('missions.complete', $mission->id));

        $claimResponse->assertRedirect(route('missions.index'));
        $claimResponse->assertSessionHas('success');

        $student->refresh();
        $expectedXp = $initialXp + (int) $mission->xp_reward;
        $this->assertSame($expectedXp, (int) $student->xp);

        $this->assertDatabaseHas('mission_user', [
            'user_id'          => $student->id,
            'mission_id'       => $mission->id,
            'current_progress' => $mission->target_count,
            'is_completed'     => true,
            'xp_claimed'       => true,
        ]);

        $indexResponse = $this->actingAs($student)->get('/misi');
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Selesai');
        $indexResponse->assertSee('XP Telah Diklaim');
        $indexResponse->assertSee('Progres: ' . $mission->target_count . '/' . $mission->target_count);

        // 2. Klaim ulang misi yang sama -> ditolak & XP tidak bertambah dua kali
        $duplicateClaim = $this->actingAs($student)
            ->post(route('missions.complete', $mission->id));

        $duplicateClaim->assertRedirect(route('missions.index'));
        $duplicateClaim->assertSessionHas('info');

        $student->refresh();
        $this->assertSame($expectedXp, (int) $student->xp);
        $this->assertSame(
            1,
            DB::table('mission_user')
                ->where('user_id', $student->id)
                ->where('mission_id', $mission->id)
                ->count()
        );
    }

    /**
     * Integrasi F-07 dengan Materi, Kuis, dan Game:
     * Menyelesaikan materi/kuis/game otomatis menambah current_progress pada misi terkait
     * dan membuka tombol Klaim +XP di halaman /misi.
     */
    public function test_completing_material_and_quiz_updates_mission_progress_and_unlocks_claim(): void
    {
        $student = User::create([
            'name'     => 'Mahasiswa Uji Integrasi',
            'email'    => 'integrasi.misi@student.ac.id',
            'password' => \Illuminate\Support\Facades\Hash::make('password123'),
            'role'     => 'mahasiswa',
            'xp'       => 0,
        ]);
        $initialXp = (int) $student->xp;

        // 1. Selesaikan 1 materi Energi Surya -> misi bertipe 'material' dengan target_count = 1 siap diklaim
        $materialMission = Mission::active()
            ->where('task_type', 'material')
            ->where('target_count', 1)
            ->firstOrFail();
        $material = Material::where('category', 'Energi Surya')->firstOrFail();

        $this->actingAs($student)
            ->post(route('materials.complete', $material->id))
            ->assertRedirect(route('materials.show', $material->id))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('mission_user', [
            'user_id'          => $student->id,
            'mission_id'       => $materialMission->id,
            'current_progress' => 1,
            'is_completed'     => false,
            'xp_claimed'       => false,
        ]);

        // Cek halaman /misi: form klaim aktif tersedia dan bisa diklaim
        $misiPage = $this->actingAs($student)->get(route('missions.index'));
        $misiPage->assertStatus(200);
        $misiPage->assertSee('Progres: 1/1');
        $misiPage->assertSee(route('missions.complete', $materialMission->id));

        $this->actingAs($student)
            ->post(route('missions.complete', $materialMission->id))
            ->assertRedirect(route('missions.index'))
            ->assertSessionHas('success');

        $student->refresh();
        $this->assertSame($initialXp + (int) $materialMission->xp_reward, (int) $student->xp);

        // 2. Submit kuis -> progres misi bertipe 'quiz' bertambah otomatis
        $quizMission = Mission::active()->where('task_type', 'quiz')->firstOrFail();
        $quiz = Quiz::with('questions')->has('questions')->firstOrFail();

        $answers = [];
        foreach ($quiz->questions as $question) {
            $answers[$question->id] = $question->answer;
        }

        $this->actingAs($student)
            ->post(route('quiz.submit', $quiz->id), ['answers' => $answers])
            ->assertStatus(200);

        $expectedQuizProgress = min((int) $quizMission->target_count, $quiz->questions->count());
        $this->assertDatabaseHas('mission_user', [
            'user_id'          => $student->id,
            'mission_id'       => $quizMission->id,
            'current_progress' => $expectedQuizProgress,
        ]);

        // 3. Selesaikan mini-game -> progres misi bertipe 'game' bertambah otomatis
        $gameMission = Mission::create([
            'title'        => 'Mainkan Simulasi Jaringan EBT',
            'description'  => 'Selesaikan 1 sesi simulasi mini-game energi bersih.',
            'xp_reward'    => 20,
            'criteria'     => 'Selesaikan 1 kali simulasi mini game.',
            'task_type'    => 'game',
            'target_count' => 1,
            'is_active'    => true,
        ]);

        $this->actingAs($student)
            ->post(route('games.complete'))
            ->assertRedirect(route('games.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('mission_user', [
            'user_id'          => $student->id,
            'mission_id'       => $gameMission->id,
            'current_progress' => 1,
            'is_completed'     => false,
            'xp_claimed'       => false,
        ]);
    }
}
