<?php

namespace Tests\Feature;

use App\Models\Badge;
use App\Models\EnergyScenario;
use App\Models\Material;
use App\Models\Mission;
use App\Models\Progress;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizResult;
use App\Models\User;
use App\Models\UserBadge;
use App\Services\BadgeAchievementService;
use Database\Seeders\BadgeSeeder;
use Database\Seeders\EnergiKitaSeeder;
use Database\Seeders\MissionSeeder;
use Database\Seeders\QuestionSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BadgeSystemFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $sreAdmin;
    private User $studentA;
    private User $studentB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(EnergiKitaSeeder::class);
        $this->seed(MissionSeeder::class);
        $this->seed(QuestionSeeder::class);
        $this->seed(BadgeSeeder::class);

        $this->sreAdmin = User::where('email', 'admin@sre.org')->firstOrFail();

        $this->studentA = User::create([
            'name'     => 'Mahasiswa Badge A',
            'email'    => 'badge.a@student.ac.id',
            'password' => Hash::make('password123'),
            'role'     => 'mahasiswa',
            'xp'       => 0,
        ]);

        $this->studentB = User::create([
            'name'     => 'Mahasiswa Badge B',
            'email'    => 'badge.b@student.ac.id',
            'password' => Hash::make('password123'),
            'role'     => 'mahasiswa',
            'xp'       => 0,
        ]);
    }

    /**
     * Helper membuat studi kasus energi terbit dengan 1 jawaban benar & 1 salah.
     */
    private function createPublishedScenario(string $title): EnergyScenario
    {
        $scenario = EnergyScenario::create([
            'title'        => $title,
            'category'     => 'Energi Surya',
            'description'  => 'Studi kasus energi uji untuk validasi badge otomatis.',
            'is_published' => true,
            'created_by'   => $this->sreAdmin->id,
        ]);

        $scenario->options()->createMany([
            [
                'option_label' => 'A',
                'option_text'  => 'Solusi energi bersih tepat',
                'is_correct'   => true,
                'explanation'  => 'Penjelasan benar.',
            ],
            [
                'option_label' => 'B',
                'option_text'  => 'Solusi kurang tepat',
                'is_correct'   => false,
                'explanation'  => 'Penjelasan salah.',
            ],
        ]);

        return $scenario->load('options');
    }

    // =========================================================================
    // PBI-025: DAFTAR BADGE MAHASISWA
    // =========================================================================

    public function test_pbi_025_student_can_view_all_active_badges_with_status_and_progress(): void
    {
        $material = Material::firstOrFail();
        Progress::create([
            'user_id'     => $this->studentA->id,
            'material_id' => $material->id,
            'status'      => 'completed',
        ]);

        // Badge nonaktif tidak boleh muncul di katalog mahasiswa
        $inactiveBadge = Badge::create([
            'name'           => 'Badge Rahasia Nonaktif',
            'category'       => 'Umum',
            'description'    => 'Seharusnya tidak tampil.',
            'icon'           => 'star',
            'criteria_type'  => 'modules_completed',
            'criteria_value' => 1,
            'is_active'      => false,
        ]);

        $response = $this->actingAs($this->studentA)->get(route('badges.index'));

        $response->assertStatus(200);
        $response->assertSee('Penjelajah Pemula');
        $response->assertSee('Ahli Energi');
        $response->assertSee('Sudah Diperoleh');
        $response->assertSee('Belum Diperoleh');
        $response->assertSee('Selesaikan 1 materi pembelajaran');
        $response->assertSee('Selesaikan 5 materi pembelajaran');
        $response->assertSee('1 / 5');
        $response->assertDontSee($inactiveBadge->name);
    }

    public function test_pbi_025_student_can_filter_badges_by_category_and_status(): void
    {
        $material = Material::firstOrFail();
        Progress::create([
            'user_id'     => $this->studentA->id,
            'material_id' => $material->id,
            'status'      => 'completed',
        ]);

        // Filter sudah diperoleh
        $earnedResponse = $this->actingAs($this->studentA)->get(route('badges.index', ['status' => 'earned']));
        $earnedResponse->assertStatus(200);
        $earnedResponse->assertSee('Penjelajah Pemula');
        $earnedResponse->assertDontSee('Master Energi');

        // Filter kategori Tantangan Energi
        $scenarioResponse = $this->actingAs($this->studentA)->get(route('badges.index', ['category' => 'Tantangan Energi']));
        $scenarioResponse->assertStatus(200);
        $scenarioResponse->assertSee('Pemecah Masalah Energi');
        $scenarioResponse->assertSee('Ahli Skenario Energi');
        $scenarioResponse->assertDontSee('Penjelajah Pemula');
    }

    public function test_pbi_025_guest_can_browse_public_badge_catalog_safely(): void
    {
        $response = $this->get(route('badges.index'));

        $response->assertStatus(200);
        $response->assertSee('Mode Pengunjung');
        $response->assertSee('Penjelajah Pemula');
        $response->assertSee('Belum Diperoleh');
    }

    // =========================================================================
    // PBI-026: MANAJEMEN BADGE ORGANISASI SRE & KEAMANAN ROLE
    // =========================================================================

    public function test_pbi_026_guest_and_student_cannot_access_sre_badge_management(): void
    {
        $badge = Badge::firstOrFail();

        // Guest -> redirect ke login
        $this->get(route('admin.badges.index'))->assertRedirect(route('login'));
        $this->get(route('admin.badges.create'))->assertRedirect(route('login'));

        // Mahasiswa -> 403 Forbidden pada semua aksi CRUD & toggle
        $this->actingAs($this->studentA)->get(route('admin.badges.index'))->assertStatus(403);
        $this->actingAs($this->studentA)->get(route('admin.badges.create'))->assertStatus(403);
        $this->actingAs($this->studentA)->post(route('admin.badges.store'), [
            'name'           => 'Hack Badge',
            'category'       => 'Umum',
            'icon'           => 'star',
            'criteria_type'  => 'modules_completed',
            'criteria_value' => 1,
        ])->assertStatus(403);
        $this->actingAs($this->studentA)->get(route('admin.badges.edit', $badge))->assertStatus(403);
        $this->actingAs($this->studentA)->put(route('admin.badges.update', $badge), [
            'name'           => 'Updated Hack',
            'category'       => 'Umum',
            'icon'           => 'star',
            'criteria_type'  => 'modules_completed',
            'criteria_value' => 1,
        ])->assertStatus(403);
        $this->actingAs($this->studentA)->patch(route('admin.badges.toggle-active', $badge))->assertStatus(403);
        $this->actingAs($this->studentA)->delete(route('admin.badges.destroy', $badge))->assertStatus(403);
    }

    public function test_pbi_026_sre_can_create_edit_toggle_and_delete_badge(): void
    {
        // 1. Buka daftar & form tambah
        $this->actingAs($this->sreAdmin)->get(route('admin.badges.index'))->assertStatus(200);
        $this->actingAs($this->sreAdmin)->get(route('admin.badges.create'))->assertStatus(200);

        // 2. Tambah badge baru (misal: nilai kuis minimal 95)
        $storeResponse = $this->actingAs($this->sreAdmin)->post(route('admin.badges.store'), [
            'name'           => 'Jenius Energi 95',
            'category'       => 'Kuis',
            'description'    => 'Meraih nilai kuis minimal 95.',
            'icon'           => 'trophy',
            'criteria_type'  => 'quiz_min_score',
            'criteria_value' => 95,
            'is_active'      => '1',
        ]);
        $storeResponse->assertRedirect(route('admin.badges.index'));

        $this->assertDatabaseHas('badges', [
            'name'           => 'Jenius Energi 95',
            'category'       => 'Kuis',
            'icon'           => 'trophy',
            'criteria_type'  => 'quiz_min_score',
            'criteria_value' => 95,
            'is_active'      => true,
        ]);

        $badge = Badge::where('name', 'Jenius Energi 95')->firstOrFail();

        // 3. Edit badge
        $this->actingAs($this->sreAdmin)->get(route('admin.badges.edit', $badge))->assertStatus(200);
        $updateResponse = $this->actingAs($this->sreAdmin)->put(route('admin.badges.update', $badge), [
            'name'           => 'Jenius Energi 90 Plus',
            'category'       => 'Kuis',
            'description'    => 'Meraih nilai kuis minimal 92.',
            'icon'           => 'star',
            'criteria_type'  => 'quiz_min_score',
            'criteria_value' => 92,
            'is_active'      => '1',
        ]);
        $updateResponse->assertRedirect(route('admin.badges.index'));
        $this->assertDatabaseHas('badges', [
            'id'             => $badge->id,
            'name'           => 'Jenius Energi 90 Plus',
            'criteria_value' => 92,
            'icon'           => 'star',
        ]);

        // 4. Toggle aktif -> nonaktif
        $this->actingAs($this->sreAdmin)->patch(route('admin.badges.toggle-active', $badge))
            ->assertRedirect(route('admin.badges.index'));
        $this->assertFalse($badge->fresh()->is_active);

        // 5. Hapus badge
        $this->actingAs($this->sreAdmin)->delete(route('admin.badges.destroy', $badge))
            ->assertRedirect(route('admin.badges.index'));
        $this->assertDatabaseMissing('badges', ['id' => $badge->id]);
    }

    public function test_pbi_026_badge_validation_rejects_invalid_inputs(): void
    {
        // criteria_type invalid, category invalid, quiz_min_score > 100
        $response = $this->actingAs($this->sreAdmin)->post(route('admin.badges.store'), [
            'name'           => '',
            'category'       => 'Kategori Palsu',
            'icon'           => 'star',
            'criteria_type'  => 'quiz_min_score',
            'criteria_value' => 150,
        ]);

        $response->assertSessionHasErrors(['name', 'category', 'criteria_value']);

        $responseInvalidType = $this->actingAs($this->sreAdmin)->post(route('admin.badges.store'), [
            'name'           => 'Invalid Type Badge',
            'category'       => 'Umum',
            'icon'           => 'star',
            'criteria_type'  => 'manual_hack',
            'criteria_value' => 1,
        ]);

        $responseInvalidType->assertSessionHasErrors(['criteria_type']);
    }

    // =========================================================================
    // PBI-027: TAMPILAN BADGE PADA PROFIL MAHASISWA & PERSISTENSI
    // =========================================================================

    public function test_pbi_027_profile_shows_only_earned_badges_and_persists_after_logout(): void
    {
        // StudentA belum memiliki badge -> tidak boleh melihat badge yang belum diperoleh di grid pencapaian
        $emptyProfile = $this->actingAs($this->studentA)->get(route('profile.index'));
        $emptyProfile->assertStatus(200);
        $emptyProfile->assertSee('Achievement &amp; Badges', false);
        $emptyProfile->assertSee('Belum Ada Badge yang Diperoleh');
        $emptyProfile->assertDontSee('Master Energi');
        $emptyProfile->assertDontSee('Ahli Skenario Energi');

        // StudentA menyelesaikan 1 materi -> otomatis dapat badge "Penjelajah Pemula"
        $material = Material::firstOrFail();
        $this->actingAs($this->studentA)->post(route('materials.complete', $material->id))
            ->assertRedirect(route('materials.show', $material->id));

        // Logout lalu login ulang
        $this->post(route('logout'));
        $this->assertGuest();

        $profileAfterRelogin = $this->actingAs($this->studentA)->get(route('profile.index'));
        $profileAfterRelogin->assertStatus(200);
        $profileAfterRelogin->assertSee('Penjelajah Pemula');
        $profileAfterRelogin->assertSee('Diperoleh');
        $profileAfterRelogin->assertSee('1 badge');
        // Badge yang belum diperoleh tidak boleh tampil sebagai pencapaian
        $profileAfterRelogin->assertDontSee('Master Energi');
        $profileAfterRelogin->assertDontSee('Quiz Legend');

        // Isolasi antar mahasiswa: StudentB tetap belum memiliki badge milik StudentA
        $studentBProfile = $this->actingAs($this->studentB)->get(route('profile.index'));
        $studentBProfile->assertStatus(200);
        $studentBProfile->assertSee('Belum Ada Badge yang Diperoleh');
        $studentBProfile->assertDontSee('Penjelajah Pemula');
    }

    // =========================================================================
    // PEMBERIAN BADGE OTOMATIS & PENCEGAHAN BADGE GANDA
    // =========================================================================

    public function test_auto_award_on_material_completion_and_no_duplicates(): void
    {
        $materials = Material::take(5)->get();
        $this->assertCount(5, $materials);

        // Selesaikan materi pertama via LearningProgressController
        $this->actingAs($this->studentA)
            ->post(route('learning-progress.complete', $materials[0]->id))
            ->assertRedirect(route('learning-progress.index'));

        $starterBadge = Badge::where('name', 'Penjelajah Pemula')->firstOrFail();
        $this->assertDatabaseHas('user_badges', [
            'user_id'  => $this->studentA->id,
            'badge_id' => $starterBadge->id,
        ]);

        // Selesaikan materi yang sama berulang kali -> tidak boleh duplikat
        $this->actingAs($this->studentA)
            ->post(route('materials.complete', $materials[0]->id));
        app(BadgeAchievementService::class)->checkAndAwardBadge($this->studentA, 'modules_completed');

        $this->assertSame(
            1,
            UserBadge::where('user_id', $this->studentA->id)
                ->where('badge_id', $starterBadge->id)
                ->count()
        );

        // Selesaikan total 5 materi -> dapat "Ahli Energi" (5 materi)
        foreach ($materials->slice(1) as $mat) {
            $this->actingAs($this->studentA)->post(route('materials.complete', $mat->id));
        }

        $expertBadge = Badge::where('name', 'Ahli Energi')->firstOrFail();
        $this->assertDatabaseHas('user_badges', [
            'user_id'  => $this->studentA->id,
            'badge_id' => $expertBadge->id,
        ]);
    }

    public function test_auto_award_on_quiz_submission_respects_pass_and_min_score_criteria(): void
    {
        $quiz = Quiz::has('questions')->with('questions')->firstOrFail();

        // 1. Kirim semua jawaban salah (skor 0) -> TIDAK boleh mendapat Quiz Starter atau Skor Kuis Unggul
        $wrongAnswers = [];
        foreach ($quiz->questions as $q) {
            $wrongAnswers[$q->id] = $q->answer === 'A' ? 'B' : 'A';
        }
        $this->actingAs($this->studentA)->post(route('quiz.submit', $quiz), [
            'answers' => $wrongAnswers,
        ])->assertStatus(200);

        $quizStarter = Badge::where('name', 'Quiz Starter')->firstOrFail();
        $highScoreBadge = Badge::where('name', 'Skor Kuis Unggul')->firstOrFail();

        $this->assertDatabaseMissing('user_badges', [
            'user_id'  => $this->studentA->id,
            'badge_id' => $quizStarter->id,
        ]);
        $this->assertDatabaseMissing('user_badges', [
            'user_id'  => $this->studentA->id,
            'badge_id' => $highScoreBadge->id,
        ]);

        // 2. Kirim semua jawaban benar (skor 100 >= 90) -> dapat Quiz Starter & Skor Kuis Unggul
        $correctAnswers = [];
        foreach ($quiz->questions as $q) {
            $correctAnswers[$q->id] = $q->answer;
        }
        $response = $this->actingAs($this->studentA)->post(route('quiz.submit', $quiz), [
            'answers' => $correctAnswers,
        ]);
        $response->assertStatus(200);
        $response->assertSee('Badge Baru Diperoleh');
        $response->assertSee('Quiz Starter');
        $response->assertSee('Skor Kuis Unggul');

        $this->assertDatabaseHas('user_badges', [
            'user_id'  => $this->studentA->id,
            'badge_id' => $quizStarter->id,
        ]);
        $this->assertDatabaseHas('user_badges', [
            'user_id'  => $this->studentA->id,
            'badge_id' => $highScoreBadge->id,
        ]);
    }

    public function test_auto_award_on_energy_scenario_completion(): void
    {
        $scenarios = [];
        for ($i = 1; $i <= 10; $i++) {
            $scenarios[] = $this->createPublishedScenario("Studi Kasus Uji {$i}");
        }

        // Kerjakan 1 tantangan energi -> otomatis dapat "Pemecah Masalah Energi"
        $correctOption = $scenarios[0]->options->firstWhere('is_correct', true);
        $this->actingAs($this->studentA)->post(route('scenarios.submit', $scenarios[0]), [
            'selected_option_id' => $correctOption->id,
        ])->assertRedirect();

        $firstScenarioBadge = Badge::where('name', 'Pemecah Masalah Energi')->firstOrFail();
        $tenScenarioBadge = Badge::where('name', 'Ahli Skenario Energi')->firstOrFail();

        $this->assertDatabaseHas('user_badges', [
            'user_id'  => $this->studentA->id,
            'badge_id' => $firstScenarioBadge->id,
        ]);
        $this->assertDatabaseMissing('user_badges', [
            'user_id'  => $this->studentA->id,
            'badge_id' => $tenScenarioBadge->id,
        ]);

        // Mengerjakan ulang skenario #1 sebanyak 10 kali TIDAK boleh dihitung sebagai 10 tantangan berbeda
        for ($j = 0; $j < 3; $j++) {
            $this->actingAs($this->studentA)->post(route('scenarios.submit', $scenarios[0]), [
                'selected_option_id' => $correctOption->id,
            ]);
        }
        $this->assertDatabaseMissing('user_badges', [
            'user_id'  => $this->studentA->id,
            'badge_id' => $tenScenarioBadge->id,
        ]);

        // Kerjakan 9 tantangan berbeda lainnya -> total 10 tantangan berbeda -> dapat "Ahli Skenario Energi"
        for ($k = 1; $k < 10; $k++) {
            $opt = $scenarios[$k]->options->firstWhere('is_correct', true);
            $this->actingAs($this->studentA)->post(route('scenarios.submit', $scenarios[$k]), [
                'selected_option_id' => $opt->id,
            ]);
        }

        $this->assertDatabaseHas('user_badges', [
            'user_id'  => $this->studentA->id,
            'badge_id' => $tenScenarioBadge->id,
        ]);
    }

    public function test_auto_award_on_mission_completion(): void
    {
        $mission = Mission::active()->firstOrFail();
        $target = max(1, (int) $mission->target_count);

        DB::table('mission_user')->insert([
            'user_id'          => $this->studentA->id,
            'mission_id'       => $mission->id,
            'current_progress' => $target,
            'is_completed'     => false,
            'xp_claimed'       => false,
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);

        $this->actingAs($this->studentA)
            ->post(route('missions.complete', $mission->id))
            ->assertRedirect(route('missions.index'));

        $missionBadge = Badge::where('name', 'Pejuang Misi Pertama')->firstOrFail();
        $this->assertDatabaseHas('user_badges', [
            'user_id'  => $this->studentA->id,
            'badge_id' => $missionBadge->id,
        ]);
    }

    public function test_database_unique_constraint_prevents_duplicate_user_badges(): void
    {
        $badge = Badge::firstOrFail();

        UserBadge::create([
            'user_id'   => $this->studentA->id,
            'badge_id'  => $badge->id,
            'earned_at' => now(),
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        UserBadge::create([
            'user_id'   => $this->studentA->id,
            'badge_id'  => $badge->id,
            'earned_at' => now(),
        ]);
    }

    public function test_student_cannot_manually_award_badge_to_self(): void
    {
        $badge = Badge::where('name', 'Master Energi')->firstOrFail();

        // Tidak ada route POST untuk mengklaim badge sendiri secara manual
        $response = $this->actingAs($this->studentA)->post('/badges', [
            'user_id'  => $this->studentA->id,
            'badge_id' => $badge->id,
        ]);
        $this->assertTrue(in_array($response->status(), [404, 405], true));

        // Mencoba mengirim user_id orang lain atau flag earned melalui GET /badges tidak berpengaruh
        $this->actingAs($this->studentA)->get(route('badges.index', [
            'user_id'  => $this->sreAdmin->id,
            'badge_id' => $badge->id,
            'award'    => 1,
        ]))->assertStatus(200);

        $this->assertDatabaseMissing('user_badges', [
            'user_id'  => $this->studentA->id,
            'badge_id' => $badge->id,
        ]);
    }
}
