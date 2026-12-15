<?php

namespace Tests\Feature;

use App\Models\Mission;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MiniGameFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * PBI-022: Halaman mini game menampilkan pilihan sumber energi relevan dan form submit.
     */
    public function test_pbi_022_game_page_displays_energy_sources_and_matching_board(): void
    {
        $response = $this->get(route('games.index'));

        $response->assertStatus(200);
        $response->assertSee('Mencocokkan Sumber Energi');
        $response->assertSee('Energi Matahari');
        $response->assertSee('Energi Angin');
        $response->assertSee('Energi Air');
        $response->assertSee('Energi Panas Bumi');
        $response->assertSee('Energi Biomassa');
        $response->assertSee('Bahan Bakar Fosil');
        $response->assertSee(route('games.submit'));
    }

    /**
     * PBI-022: Validasi mengharuskan seluruh pasangan diisi sebelum submit.
     */
    public function test_pbi_022_submit_requires_all_pairs_to_be_matched(): void
    {
        $response = $this->from(route('games.index'))->post(route('games.submit'), [
            'matches' => [
                'clue_1' => 'matahari',
            ],
        ]);

        $response->assertRedirect(route('games.index'));
        $response->assertSessionHasErrors([
            'matches.clue_2',
            'matches.clue_3',
            'matches.clue_4',
            'matches.clue_5',
            'matches.clue_6',
        ]);
    }

    /**
     * PBI-023 & PBI-024: Penilaian otomatis, umpan balik hijau/merah, penjelasan, skor poin/persentase, dan tombol Main Lagi.
     */
    public function test_pbi_023_and_024_submit_evaluates_answers_shows_feedback_and_final_score(): void
    {
        // 4 benar, 2 salah
        $response = $this->post(route('games.submit'), [
            'matches' => [
                'clue_1' => 'matahari',   // Benar
                'clue_2' => 'angin',      // Benar
                'clue_3' => 'air',        // Benar
                'clue_4' => 'panas_bumi', // Benar
                'clue_5' => 'fosil',      // Salah (seharusnya biomassa)
                'clue_6' => 'biomassa',   // Salah (seharusnya fosil)
            ],
        ]);

        $response->assertStatus(200);
        $response->assertSee('Skor Akhir Mini Game');
        $response->assertSee('67%');
        $response->assertSee('400 / 600 Poin');
        $response->assertSee('Benar!');
        $response->assertSee('Salah!');
        $response->assertSee('Penjelasan Sumber Energi');
        $response->assertSee('Main Lagi');
        $response->assertSee(route('games.index'));
    }

    /**
     * PBI-024: Skor sempurna 100% (600/600 Poin) saat seluruh pasangan benar.
     */
    public function test_pbi_024_perfect_score_displays_100_percent_and_no_wrong_indicator(): void
    {
        $response = $this->post(route('games.submit'), [
            'matches' => [
                'clue_1' => 'matahari',
                'clue_2' => 'angin',
                'clue_3' => 'air',
                'clue_4' => 'panas_bumi',
                'clue_5' => 'biomassa',
                'clue_6' => 'fosil',
            ],
        ]);

        $response->assertStatus(200);
        $response->assertSee('100%');
        $response->assertSee('600 / 600 Poin');
        $response->assertSee('Benar!');
        $response->assertDontSee('Salah!');
    }

    /**
     * Integrasi F-07 Misi Harian & kompatibilitas rute games.complete tetap terjaga.
     */
    public function test_completing_matching_game_updates_game_mission_progress(): void
    {
        $student = User::where('email', 'faris@student.ac.id')->firstOrFail();

        $gameMission = Mission::create([
            'title'        => 'Mainkan Mini Game Sumber Energi',
            'description'  => 'Selesaikan 1 kali mini game mencocokkan sumber energi.',
            'xp_reward'    => 25,
            'criteria'     => 'Selesaikan 1 permainan.',
            'task_type'    => 'game',
            'target_count' => 1,
            'is_active'    => true,
        ]);

        $this->actingAs($student)->post(route('games.submit'), [
            'matches' => [
                'clue_1' => 'matahari',
                'clue_2' => 'angin',
                'clue_3' => 'air',
                'clue_4' => 'panas_bumi',
                'clue_5' => 'biomassa',
                'clue_6' => 'fosil',
            ],
        ])->assertStatus(200);

        $this->assertDatabaseHas('mission_user', [
            'user_id'          => $student->id,
            'mission_id'       => $gameMission->id,
            'current_progress' => 1,
        ]);
    }
}
