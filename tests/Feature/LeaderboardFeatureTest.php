<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Mission;
use App\Models\Progress;
use App\Models\Quiz;
use App\Models\QuizResult;
use App\Models\User;
use Database\Seeders\EnergiKitaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LeaderboardFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EnergiKitaSeeder::class);
    }

    /**
     * PBI-028: GET /leaderboard (JSON) mengurutkan hanya mahasiswa berdasarkan XP tertinggi.
     */
    public function test_pbi_028_api_orders_students_by_xp_desc_and_excludes_admins(): void
    {
        $citra = User::create([
            'name'     => 'Citra Dewi',
            'email'    => 'citra@student.ac.id',
            'password' => Hash::make('password123'),
            'role'     => 'mahasiswa',
            'xp'       => 300,
        ]);

        $andi = User::create([
            'name'     => 'Andi Pratama',
            'email'    => 'andi@student.ac.id',
            'password' => Hash::make('password123'),
            'role'     => 'mahasiswa',
            'xp'       => 1200,
        ]);

        // Admin SRE (xp 450 dari seeder) tidak boleh masuk daftar peringkat mahasiswa
        $response = $this->getJson(route('leaderboard.index'));

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.sorted_by', 'xp_desc')
            ->assertJsonPath('meta.total_participants', 3);

        $data = $response->json('data');
        $this->assertCount(3, $data);

        // Urutan harus: Andi (1200) -> Citra (300) -> Faris (85)
        $this->assertSame($andi->id, $data[0]['id']);
        $this->assertSame(1, $data[0]['rank']);
        $this->assertSame(1200, $data[0]['total_xp']);

        $this->assertSame($citra->id, $data[1]['id']);
        $this->assertSame(2, $data[1]['rank']);
        $this->assertSame(300, $data[1]['total_xp']);

        $this->assertSame('Faris Dzakiy', $data[2]['name']);
        $this->assertSame(3, $data[2]['rank']);
        $this->assertSame(85, $data[2]['total_xp']);

        $roles = array_column($data, 'role');
        $this->assertNotContains('sre', $roles);
        $this->assertNotContains('admin', $roles);
    }

    /**
     * PBI-028: Halaman HTML leaderboard menampilkan peringkat, nama pengguna, dan total XP.
     */
    public function test_pbi_028_page_renders_leaderboard_table_correctly(): void
    {
        User::create([
            'name'     => 'Budi Santoso',
            'email'    => 'budi@student.ac.id',
            'password' => Hash::make('password123'),
            'role'     => 'mahasiswa',
            'xp'       => 1200,
        ]);

        $response = $this->get(route('leaderboard.index'));

        $response->assertStatus(200)
            ->assertSee('Papan Peringkat Mahasiswa')
            ->assertSee('Budi Santoso')
            ->assertSee('1.200 XP')
            ->assertSee('Faris Dzakiy')
            ->assertSee('85 XP');

        // Budi (1200 XP) harus muncul sebelum Faris (85 XP)
        $content = $response->getContent();
        $this->assertLessThan(strpos($content, 'Faris Dzakiy'), strpos($content, 'Budi Santoso'));
    }

    /**
     * PBI-029: Total XP pada leaderboard selalu mencerminkan akumulasi riwayat aktivitas (misi diklaim & kuis lulus).
     */
    public function test_pbi_029_total_xp_reflects_recorded_activity_history(): void
    {
        $student = User::create([
            'name'     => 'Raka Wijaya',
            'email'    => 'raka@student.ac.id',
            'password' => Hash::make('password123'),
            'role'     => 'mahasiswa',
            'xp'       => 0,
        ]);

        $material = Material::firstOrFail();
        $quiz = Quiz::firstOrFail();
        $mission = Mission::active()->firstOrFail();

        // Catat aktivitas selesai materi, lulus kuis (+50 XP), dan klaim misi (+xp_reward)
        Progress::create([
            'user_id'     => $student->id,
            'material_id' => $material->id,
            'status'      => 'completed',
        ]);

        QuizResult::create([
            'user_id' => $student->id,
            'quiz_id' => $quiz->id,
            'score'   => 100,
        ]);

        DB::table('mission_user')->insert([
            'user_id'          => $student->id,
            'mission_id'       => $mission->id,
            'current_progress' => $mission->target_count,
            'is_completed'     => true,
            'xp_claimed'       => true,
            'completed_at'     => now(),
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);

        $expectedActivityXp = 50 + (int) $mission->xp_reward;

        $response = $this->actingAs($student)->getJson(route('leaderboard.index'));
        $response->assertStatus(200);

        $currentUser = $response->json('current_user');
        $this->assertSame($expectedActivityXp, $currentUser['total_xp']);
        $this->assertSame(50, $currentUser['activity']['xp_from_quizzes']);
        $this->assertSame((int) $mission->xp_reward, $currentUser['activity']['xp_from_missions']);
        $this->assertSame($expectedActivityXp, $currentUser['activity']['xp_recorded_activities']);
        $this->assertSame(1, $currentUser['activity']['completed_materials_count']);
        $this->assertSame(1, $currentUser['activity']['passed_quizzes_count']);
        $this->assertSame(1, $currentUser['activity']['completed_missions_count']);
    }

    /**
     * PBI-030: Posisi pengguna aktif dihitung akurat (termasuk saat ada nilai XP seri & saat di luar limit tampilan).
     */
    public function test_pbi_030_current_user_rank_and_highlight_are_accurate(): void
    {
        $topStudent = User::create([
            'name'     => 'Siti Aisyah',
            'email'    => 'siti@student.ac.id',
            'password' => Hash::make('password123'),
            'role'     => 'mahasiswa',
            'xp'       => 1500,
        ]);

        $tie1 = User::create([
            'name'     => 'Dina Laras',
            'email'    => 'dina@student.ac.id',
            'password' => Hash::make('password123'),
            'role'     => 'mahasiswa',
            'xp'       => 500,
        ]);

        $tie2 = User::create([
            'name'     => 'Eko Prasetyo',
            'email'    => 'eko@student.ac.id',
            'password' => Hash::make('password123'),
            'role'     => 'mahasiswa',
            'xp'       => 500,
        ]);

        $faris = User::where('email', 'faris@student.ac.id')->firstOrFail(); // 85 XP -> rank #4

        // Cek respons JSON saat Faris login dengan ?limit=2 (Faris di luar top 2, tapi rank tetap #4)
        $jsonResponse = $this->actingAs($faris)->getJson(route('leaderboard.index', ['limit' => 2]));
        $jsonResponse->assertStatus(200)
            ->assertJsonPath('meta.total_participants', 4)
            ->assertJsonPath('meta.displayed_count', 2)
            ->assertJsonPath('current_user.in_leaderboard', true)
            ->assertJsonPath('current_user.visible_in_table', false)
            ->assertJsonPath('current_user.rank', 4)
            ->assertJsonPath('current_user.total_xp', 85)
            ->assertJsonPath('current_user.summary_text', 'Peringkat Anda: #4 — 85 XP');

        // Cek seri rank pada tie1 & tie2
        $fullJson = $this->actingAs($tie2)->getJson(route('leaderboard.index'));
        $ranksById = collect($fullJson->json('data'))->pluck('rank', 'id');
        $this->assertSame(1, $ranksById[$topStudent->id]);
        $this->assertSame(2, $ranksById[$tie1->id]);
        $this->assertSame(2, $ranksById[$tie2->id]);
        $this->assertSame(4, $ranksById[$faris->id]);

        // Cek halaman HTML menampilkan kartu ringkasan & highlight baris akun sendiri
        $pageResponse = $this->actingAs($faris)->get(route('leaderboard.index'));
        $pageResponse->assertStatus(200)
            ->assertSee('Peringkat Anda: #4 — 85 XP')
            ->assertSee('data-current-user="true"', false)
            ->assertSee('Anda');
    }

    /**
     * PBI-030: Guest dan Admin SRE ditangani dengan aman tanpa masuk ke peringkat mahasiswa.
     */
    public function test_pbi_030_guest_and_sre_admin_handling(): void
    {
        // Guest
        $guestJson = $this->getJson(route('leaderboard.index'));
        $guestJson->assertStatus(200)
            ->assertJsonPath('current_user', null);

        $guestPage = $this->get(route('leaderboard.index'));
        $guestPage->assertStatus(200)
            ->assertSee('Masuk untuk melihat peringkat akun Anda.');

        // Admin SRE
        $admin = User::where('email', 'admin@sre.org')->firstOrFail();
        $adminJson = $this->actingAs($admin)->getJson(route('leaderboard.index'));
        $adminJson->assertStatus(200)
            ->assertJsonPath('current_user.is_authenticated', true)
            ->assertJsonPath('current_user.is_mahasiswa', false)
            ->assertJsonPath('current_user.in_leaderboard', false)
            ->assertJsonPath('current_user.rank', null);

        $adminPage = $this->actingAs($admin)->get(route('leaderboard.index'));
        $adminPage->assertStatus(200)
            ->assertSee('Papan peringkat ini menampilkan khusus pengguna dengan role Mahasiswa.');
    }

    /**
     * Memastikan endpoint /api/leaderboard juga berfungsi konsisten.
     */
    public function test_api_route_leaderboard_returns_valid_json(): void
    {
        $response = $this->getJson(route('api.leaderboard.index'));

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data',
                'current_user',
                'meta' => [
                    'total_participants',
                    'displayed_count',
                    'limit',
                    'highest_xp',
                    'average_xp',
                    'total_xp_pool',
                    'sorted_by',
                ],
            ]);
    }
}
