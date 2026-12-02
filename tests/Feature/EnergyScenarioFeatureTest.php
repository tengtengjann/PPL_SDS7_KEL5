<?php

namespace Tests\Feature;

use App\Models\EnergyScenario;
use App\Models\EnergyScenarioOption;
use App\Models\EnergyScenarioSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EnergyScenarioFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $sreAdmin;
    private User $studentA;
    private User $studentB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sreAdmin = User::create([
            'name' => 'Admin SRE Test',
            'email' => 'sre.test@sre.org',
            'password' => Hash::make('password123'),
            'role' => 'sre',
            'xp' => 450,
        ]);

        $this->studentA = User::create([
            'name' => 'Mahasiswa Satu',
            'email' => 'mhs1@student.ac.id',
            'password' => Hash::make('password123'),
            'role' => 'mahasiswa',
            'xp' => 85,
        ]);

        $this->studentB = User::create([
            'name' => 'Mahasiswa Dua',
            'email' => 'mhs2@student.ac.id',
            'password' => Hash::make('password123'),
            'role' => 'mahasiswa',
            'xp' => 40,
        ]);
    }

    /**
     * Helper untuk membuat studi kasus uji beserta pilihan solusi di database test.
     */
    private function createScenario(bool $published = true, string $title = 'Optimalisasi Listrik Desa Pesisir'): EnergyScenario
    {
        $scenario = EnergyScenario::create([
            'title' => $title,
            'category' => 'Energi Surya',
            'description' => 'Desa pesisir dengan radiasi matahari tinggi mengalami pemadaman bergilir karena ketergantungan genset diesel.',
            'is_published' => $published,
            'created_by' => $this->sreAdmin->id,
        ]);

        $scenario->options()->createMany([
            [
                'option_label' => 'A',
                'option_text' => 'Membangun PLTS Komunal dengan penyimpanan baterai',
                'is_correct' => true,
                'explanation' => 'PENJELASAN_BENAR_DB: PLTS komunal memanfaatkan potensi radiasi surya lokal dan mengurangi ketergantungan solar.',
            ],
            [
                'option_label' => 'B',
                'option_text' => 'Menambah unit genset diesel berkapasitas besar',
                'is_correct' => false,
                'explanation' => 'PENJELASAN_SALAH_DB: Menambah genset diesel justru meningkatkan emisi karbon dan biaya bahan bakar jangka panjang.',
            ],
            [
                'option_label' => 'C',
                'option_text' => 'Membatasi penggunaan listrik hanya 2 jam sehari tanpa transisi energi',
                'is_correct' => false,
                'explanation' => 'PENJELASAN_SALAH_C_DB: Pembatasan ekstrem menghambat aktivitas produktif warga dan tidak menyelesaikan akar masalah.',
            ],
        ]);

        return $scenario->load('options');
    }

    // =========================================================================
    // PBI-031: PENGELOLAAN STUDI KASUS OLEH ORGANISASI SRE
    // =========================================================================

    public function test_pbi_031_guest_and_student_cannot_access_sre_scenario_management(): void
    {
        $scenario = $this->createScenario();

        // Guest di-redirect ke login
        $this->get(route('admin.scenarios.index'))->assertRedirect(route('login'));
        $this->get(route('admin.scenarios.create'))->assertRedirect(route('login'));

        // Mahasiswa dilarang (403 Forbidden) mengakses seluruh aksi pengelolaan SRE
        $this->actingAs($this->studentA)->get(route('admin.scenarios.index'))->assertStatus(403);
        $this->actingAs($this->studentA)->get(route('admin.scenarios.create'))->assertStatus(403);
        $this->actingAs($this->studentA)->post(route('admin.scenarios.store'), [])->assertStatus(403);
        $this->actingAs($this->studentA)->get(route('admin.scenarios.edit', $scenario))->assertStatus(403);
        $this->actingAs($this->studentA)->put(route('admin.scenarios.update', $scenario), [])->assertStatus(403);
        $this->actingAs($this->studentA)->patch(route('admin.scenarios.toggle-publish', $scenario))->assertStatus(403);
        $this->actingAs($this->studentA)->delete(route('admin.scenarios.destroy', $scenario))->assertStatus(403);
    }

    public function test_pbi_031_sre_can_create_edit_toggle_publish_and_delete_scenario(): void
    {
        // 1. Buka halaman daftar & form tambah
        $this->actingAs($this->sreAdmin)->get(route('admin.scenarios.index'))->assertStatus(200);
        $this->actingAs($this->sreAdmin)->get(route('admin.scenarios.create'))->assertStatus(200);

        // 2. Tambah studi kasus baru dengan 3 pilihan solusi, 1 benar, dan penjelasan tiap pilihan
        $storeResponse = $this->actingAs($this->sreAdmin)->post(route('admin.scenarios.store'), [
            'title' => 'Efisiensi Energi Gedung Kampus',
            'category' => 'Hemat Energi',
            'description' => 'Konsumsi listrik AC dan lampu gedung kampus melonjak pada jam kosong.',
            'is_published' => '0',
            'correct_option' => '1',
            'options' => [
                [
                    'option_text' => 'Membiarkan AC menyala 24 jam agar suhu stabil',
                    'explanation' => 'Membiarkan AC menyala terus menerus memboroskan daya listrik.',
                ],
                [
                    'option_text' => 'Memasang sensor gerak LED dan jadwal otomatis AC',
                    'explanation' => 'Otomasi pencahayaan dan HVAC memangkas beban listrik tanpa mengganggu kenyamanan.',
                ],
                [
                    'option_text' => 'Mematikan seluruh listrik gedung selama jam kuliah',
                    'explanation' => 'Mematikan listrik saat jam kuliah mengganggu kegiatan akademik.',
                ],
            ],
        ]);

        $storeResponse->assertRedirect(route('admin.scenarios.index'));

        $scenario = EnergyScenario::where('title', 'Efisiensi Energi Gedung Kampus')->with('options')->first();
        $this->assertNotNull($scenario);
        $this->assertFalse($scenario->is_published);
        $this->assertEquals($this->sreAdmin->id, $scenario->created_by);
        $this->assertCount(3, $scenario->options);
        $this->assertEquals(1, $scenario->options->where('is_correct', true)->count());
        $this->assertEquals('B', $scenario->options->firstWhere('is_correct', true)->option_label);

        // 3. Edit studi kasus (ubah judul, ubah kunci jawaban ke pilihan 0, publikasikan)
        $existingOptions = $scenario->options->values();
        $updateResponse = $this->actingAs($this->sreAdmin)->put(route('admin.scenarios.update', $scenario), [
            'title' => 'Efisiensi Energi Gedung Kampus (Revisi)',
            'category' => 'Hemat Energi',
            'description' => 'Deskripsi revisi konsumsi listrik gedung kampus.',
            'is_published' => '1',
            'correct_option' => '0',
            'options' => [
                [
                    'id' => $existingOptions[0]->id,
                    'option_text' => 'Audit energi & otomasi lampu LED + AC',
                    'explanation' => 'Penjelasan revisi untuk pilihan A yang kini menjadi solusi paling tepat.',
                ],
                [
                    'id' => $existingOptions[1]->id,
                    'option_text' => 'Mengganti seluruh lampu dengan lampu pijar',
                    'explanation' => 'Penjelasan revisi untuk pilihan B yang boros energi.',
                ],
            ],
        ]);

        $updateResponse->assertRedirect(route('admin.scenarios.index'));
        $scenario->refresh()->load('options');
        $this->assertEquals('Efisiensi Energi Gedung Kampus (Revisi)', $scenario->title);
        $this->assertTrue($scenario->is_published);
        $this->assertCount(2, $scenario->options);
        $this->assertEquals('A', $scenario->options->firstWhere('is_correct', true)->option_label);

        // 4. Toggle publish -> menjadi Draft
        $this->actingAs($this->sreAdmin)
            ->patch(route('admin.scenarios.toggle-publish', $scenario))
            ->assertRedirect(route('admin.scenarios.index'));
        $this->assertFalse($scenario->fresh()->is_published);

        // 5. Hapus studi kasus
        $this->actingAs($this->sreAdmin)
            ->delete(route('admin.scenarios.destroy', $scenario))
            ->assertRedirect(route('admin.scenarios.index'));
        $this->assertDatabaseMissing('energy_scenarios', ['id' => $scenario->id]);
    }

    public function test_pbi_031_store_validates_minimum_options_and_explanations(): void
    {
        $response = $this->actingAs($this->sreAdmin)->post(route('admin.scenarios.store'), [
            'title' => 'Kasus Tidak Lengkap',
            'category' => 'Energi Angin',
            'description' => 'Deskripsi kasus.',
            'correct_option' => '0',
            'options' => [
                [
                    'option_text' => 'Hanya satu opsi',
                    'explanation' => '',
                ],
            ],
        ]);

        $response->assertSessionHasErrors(['options', 'options.0.explanation']);
    }

    // =========================================================================
    // PBI-032: MAHASISWA MEMILIH SOLUSI STUDI KASUS ENERGI
    // =========================================================================

    public function test_pbi_032_student_only_sees_published_scenarios_and_cannot_access_drafts(): void
    {
        $published = $this->createScenario(true, 'Kasus Terpublikasi');
        $draft = $this->createScenario(false, 'Kasus Draft Rahasia');

        // Guest di-redirect ke login
        $this->get(route('scenarios.index'))->assertRedirect(route('login'));

        // Mahasiswa hanya melihat kasus yang sudah dipublikasikan
        $listResponse = $this->actingAs($this->studentA)->get(route('scenarios.index'));
        $listResponse->assertStatus(200);
        $listResponse->assertSee('Kasus Terpublikasi');
        $listResponse->assertDontSee('Kasus Draft Rahasia');

        // Draft tidak bisa dibuka detail maupun dikirim jawabannya (404)
        $this->actingAs($this->studentA)->get(route('scenarios.show', $draft))->assertStatus(404);
        $this->actingAs($this->studentA)->post(route('scenarios.submit', $draft), [
            'selected_option_id' => $draft->options->first()->id,
        ])->assertStatus(404);

        // Detail kasus terpublikasi tampil lengkap TANPA membocorkan kunci jawaban / penjelasan
        $showResponse = $this->actingAs($this->studentA)->get(route('scenarios.show', $published));
        $showResponse->assertStatus(200);
        $showResponse->assertSee($published->title);
        $showResponse->assertSee($published->category);
        $showResponse->assertSee($published->description);
        $showResponse->assertSee('Kirim Jawaban');
        $showResponse->assertDontSee('PENJELASAN_BENAR_DB');
        $showResponse->assertDontSee('PENJELASAN_SALAH_DB');
    }

    public function test_pbi_032_submit_requires_valid_option_belonging_to_scenario_and_ignores_spoofed_user_id(): void
    {
        $scenario1 = $this->createScenario(true, 'Skenario Pertama');
        $scenario2 = $this->createScenario(true, 'Skenario Kedua');

        // 1. Wajib memilih satu jawaban
        $this->actingAs($this->studentA)
            ->post(route('scenarios.submit', $scenario1), [])
            ->assertSessionHasErrors('selected_option_id');

        // 2. Opsi milik studi kasus lain harus ditolak validasi
        $foreignOption = $scenario2->options->first();
        $this->actingAs($this->studentA)
            ->post(route('scenarios.submit', $scenario1), [
                'selected_option_id' => $foreignOption->id,
            ])
            ->assertSessionHasErrors('selected_option_id');

        // 3. Mengirim user_id palsu dari frontend harus diabaikan (disimpan dengan Auth::id())
        $validOption = $scenario1->options->firstWhere('is_correct', true);
        $this->actingAs($this->studentA)
            ->post(route('scenarios.submit', $scenario1), [
                'selected_option_id' => $validOption->id,
                'user_id' => $this->studentB->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('energy_scenario_submissions', [
            'user_id' => $this->studentA->id,
            'energy_scenario_id' => $scenario1->id,
            'selected_option_id' => $validOption->id,
            'is_correct' => true,
        ]);
        $this->assertDatabaseMissing('energy_scenario_submissions', [
            'user_id' => $this->studentB->id,
        ]);
    }

    // =========================================================================
    // PBI-033: HASIL DAN PENJELASAN SOLUSI + KEAMANAN KEPEMILIKAN
    // =========================================================================

    public function test_pbi_033_correct_submission_displays_status_and_database_explanation(): void
    {
        $scenario = $this->createScenario(true);
        $correctOption = $scenario->options->firstWhere('is_correct', true);

        $submitResponse = $this->actingAs($this->studentA)->post(route('scenarios.submit', $scenario), [
            'selected_option_id' => $correctOption->id,
        ]);

        $submission = EnergyScenarioSubmission::where('user_id', $this->studentA->id)->latest('id')->first();
        $this->assertNotNull($submission);
        $this->assertTrue($submission->is_correct);
        $submitResponse->assertRedirect(route('scenarios.result', $submission));

        $resultResponse = $this->actingAs($this->studentA)->get(route('scenarios.result', $submission));
        $resultResponse->assertStatus(200);
        $resultResponse->assertSee('Benar');
        $resultResponse->assertSee($correctOption->option_text);
        $resultResponse->assertSee($correctOption->explanation);
        $resultResponse->assertDontSee('Solusi yang Benar');
    }

    public function test_pbi_033_wrong_submission_displays_selected_explanation_and_correct_solution_explanation(): void
    {
        $scenario = $this->createScenario(true);
        $wrongOption = $scenario->options->firstWhere('is_correct', false);
        $correctOption = $scenario->options->firstWhere('is_correct', true);

        $submitResponse = $this->actingAs($this->studentA)->post(route('scenarios.submit', $scenario), [
            'selected_option_id' => $wrongOption->id,
        ]);

        $submission = EnergyScenarioSubmission::where('user_id', $this->studentA->id)->latest('id')->first();
        $this->assertNotNull($submission);
        $this->assertFalse($submission->is_correct);
        $submitResponse->assertRedirect(route('scenarios.result', $submission));

        $resultResponse = $this->actingAs($this->studentA)->get(route('scenarios.result', $submission));
        $resultResponse->assertStatus(200);
        $resultResponse->assertSee('Kurang Tepat');
        // Pilihan yang dipilih + penjelasannya dari DB
        $resultResponse->assertSee($wrongOption->option_text);
        $resultResponse->assertSee($wrongOption->explanation);
        // Solusi yang benar + penjelasannya dari DB
        $resultResponse->assertSee('Solusi yang Benar');
        $resultResponse->assertSee($correctOption->option_text);
        $resultResponse->assertSee($correctOption->explanation);
    }

    public function test_pbi_033_student_cannot_view_another_students_submission_result(): void
    {
        $scenario = $this->createScenario(true);
        $option = $scenario->options->first();

        $submissionA = EnergyScenarioSubmission::create([
            'user_id' => $this->studentA->id,
            'energy_scenario_id' => $scenario->id,
            'selected_option_id' => $option->id,
            'is_correct' => (bool) $option->is_correct,
        ]);

        // Mahasiswa A dapat melihat miliknya sendiri
        $this->actingAs($this->studentA)
            ->get(route('scenarios.result', $submissionA))
            ->assertStatus(200);

        // Mahasiswa B dilarang (403 Forbidden) mengakses hasil Mahasiswa A
        $this->actingAs($this->studentB)
            ->get(route('scenarios.result', $submissionA))
            ->assertStatus(403);
    }
}
