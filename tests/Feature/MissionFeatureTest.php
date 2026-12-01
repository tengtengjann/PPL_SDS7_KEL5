<?php

namespace Tests\Feature;

use App\Models\Mission;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MissionFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * PBI-019: Menampilkan daftar misi harian aktif beserta deskripsi, progres, dan reward XP.
     */
    public function test_pbi_019_mission_index_displays_active_daily_missions(): void
    {
        $response = $this->get(route('missions.index'));

        $response->assertStatus(200);
        $this->assertEquals(url('/misi'), route('missions.index'));

        $activeMissions = Mission::active()->get();
        $this->assertGreaterThanOrEqual(3, $activeMissions->count());

        foreach ($activeMissions as $mission) {
            $response->assertSee($mission->title);
            $response->assertSee($mission->description);
            $response->assertSee($mission->criteria);
            $response->assertSee('+' . $mission->xp_reward . ' XP');
            $response->assertSee('Progres: 0/' . $mission->target_count);
        }

        $response->assertSee('Misi Harian EnergiKita');
        $response->assertSee('Belum Selesai');
        $response->assertSee('Kerjakan Tugas');
        $response->assertDontSee('Simulasi Progres +1 (Mode Demo)');
        $response->assertSee(route('materials.index'));
        $response->assertSee(route('quizzes.index'));

        // Misi non-aktif tidak boleh ditampilkan
        $inactiveMission = Mission::create([
            'title'        => 'Misi Nonaktif Rahasia',
            'description'  => 'Tidak boleh muncul di daftar misi aktif.',
            'xp_reward'    => 99,
            'criteria'     => 'Kriteria nonaktif',
            'task_type'    => 'material',
            'target_count' => 1,
            'is_active'    => false,
        ]);

        $responseAfter = $this->get(route('missions.index'));
        $responseAfter->assertStatus(200);
        $responseAfter->assertDontSee($inactiveMission->title);
    }

    /**
     * PBI-020 & PBI-021 (Authenticated): Progres harus terpenuhi sebelum klaim,
     * dan mencegah klaim XP ganda.
     */
    public function test_pbi_020_and_021_authenticated_user_completes_mission_and_prevents_double_claim(): void
    {
        $student = User::where('email', 'faris@student.ac.id')->firstOrFail();
        $initialXp = $student->xp;

        $mission = Mission::active()->firstOrFail();

        // Klaim sebelum syarat terpenuhi harus ditolak
        $premature = $this->actingAs($student)
            ->post(route('missions.complete', $mission->id));
        $premature->assertRedirect(route('missions.index'));
        $premature->assertSessionHas('error');

        $student->refresh();
        $this->assertEquals($initialXp, $student->xp);

        // Penuhi progres sampai target_count
        for ($i = 0; $i < $mission->target_count; $i++) {
            $this->actingAs($student)
                ->post(route('missions.progress', $mission->id))
                ->assertRedirect(route('missions.index'));
        }

        // Klaim pertama kali -> berhasil dan XP bertambah
        $response = $this->actingAs($student)
            ->post(route('missions.complete', $mission->id));

        $response->assertRedirect(route('missions.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('mission_user', [
            'user_id'          => $student->id,
            'mission_id'       => $mission->id,
            'current_progress' => $mission->target_count,
            'is_completed'     => true,
            'xp_claimed'       => true,
        ]);

        $student->refresh();
        $this->assertEquals($initialXp + $mission->xp_reward, $student->xp);

        // Pastikan UI /misi menampilkan status "Selesai", "XP Telah Diklaim", dan total XP terbaru
        $afterIndex = $this->actingAs($student)->get(route('missions.index'));
        $afterIndex->assertStatus(200);
        $afterIndex->assertSee('Selesai');
        $afterIndex->assertSee('XP Telah Diklaim');
        $afterIndex->assertSee(number_format($student->xp) . ' XP');

        // Klaim ulang misi yang sama -> XP TIDAK bertambah lagi (prevent double claim)
        $duplicateResponse = $this->actingAs($student)
            ->post(route('missions.complete', $mission->id));

        $duplicateResponse->assertRedirect(route('missions.index'));
        $duplicateResponse->assertSessionHas('info');

        $student->refresh();
        $this->assertEquals($initialXp + $mission->xp_reward, $student->xp);
        $this->assertEquals(
            1,
            DB::table('mission_user')
                ->where('user_id', $student->id)
                ->where('mission_id', $mission->id)
                ->count()
        );
    }

    /**
     * PBI-020 & PBI-021 (Guest / Session): Mendukung simulasi progres & klaim XP di session
     * serta menolak klaim sebelum syarat terpenuhi maupun klaim ganda.
     */
    public function test_pbi_020_and_021_guest_can_complete_mission_via_session_without_double_claim(): void
    {
        $mission = Mission::active()->firstOrFail();

        // 1. Guest mencoba klaim sebelum progres terpenuhi -> ditolak
        $premature = $this->post(route('missions.complete', $mission->id));
        $premature->assertRedirect(route('missions.index'));
        $premature->assertSessionHas('error');

        // 2. Guest mensimulasikan progres hingga target_count
        for ($i = 0; $i < $mission->target_count; $i++) {
            $this->post(route('missions.progress', $mission->id))
                ->assertRedirect(route('missions.index'));
        }

        // 3. Guest menyelesaikan & klaim misi pertama kali
        $response = $this->post(route('missions.complete', $mission->id));
        $response->assertRedirect(route('missions.index'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('guest_xp', $mission->xp_reward);

        // 4. Guest mencoba klaim ulang misi yang sama -> XP session tidak bertambah
        $duplicateResponse = $this->post(route('missions.complete', $mission->id));
        $duplicateResponse->assertRedirect(route('missions.index'));
        $duplicateResponse->assertSessionHas('info');
        $duplicateResponse->assertSessionHas('guest_xp', $mission->xp_reward);

        // 5. Halaman index membaca status & total XP dari session
        $indexResponse = $this->get(route('missions.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertViewHas('totalXp', $mission->xp_reward);
        $indexResponse->assertViewHas('completedCount', 1);
    }

    /**
     * Memastikan misi tidak aktif tidak bisa diklaim XP-nya.
     */
    public function test_inactive_mission_cannot_be_completed(): void
    {
        $student = User::where('email', 'faris@student.ac.id')->firstOrFail();
        $initialXp = $student->xp;

        $inactiveMission = Mission::create([
            'title'        => 'Misi Kedaluwarsa',
            'description'  => 'Misi sudah berakhir.',
            'xp_reward'    => 50,
            'criteria'     => 'Tidak aktif',
            'task_type'    => 'material',
            'target_count' => 1,
            'is_active'    => false,
        ]);

        $response = $this->actingAs($student)
            ->post(route('missions.complete', $inactiveMission->id));

        $response->assertRedirect(route('missions.index'));
        $response->assertSessionHas('error');

        $student->refresh();
        $this->assertEquals($initialXp, $student->xp);
        $this->assertDatabaseMissing('mission_user', [
            'user_id'    => $student->id,
            'mission_id' => $inactiveMission->id,
        ]);
    }
}
