<?php

namespace App\Http\Controllers;

use App\Services\MissionProgressService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MiniGameController extends Controller
{
    /**
     * Poin yang diberikan untuk setiap pasangan sumber energi yang benar (PBI-024).
     */
    public const POINTS_PER_CORRECT = 100;

    /**
     * Daftar sumber energi yang tersedia pada Mini Game F-08 (PBI-022).
     *
     * @return array<string, array<string, string>>
     */
    private function energySources(): array
    {
        return [
            'matahari' => [
                'key'      => 'matahari',
                'name'     => 'Energi Matahari',
                'tag'      => 'Surya / Fotovoltaik',
                'category' => 'Energi Terbarukan',
                'icon'     => 'sun',
            ],
            'angin' => [
                'key'      => 'angin',
                'name'     => 'Energi Angin',
                'tag'      => 'Bayu / Turbin Angin',
                'category' => 'Energi Terbarukan',
                'icon'     => 'wind',
            ],
            'air' => [
                'key'      => 'air',
                'name'     => 'Energi Air',
                'tag'      => 'Hidro / PLTA & PLTMH',
                'category' => 'Energi Terbarukan',
                'icon'     => 'droplet',
            ],
            'panas_bumi' => [
                'key'      => 'panas_bumi',
                'name'     => 'Energi Panas Bumi',
                'tag'      => 'Geotermal / PLTP',
                'category' => 'Energi Terbarukan',
                'icon'     => 'flame',
            ],
            'biomassa' => [
                'key'      => 'biomassa',
                'name'     => 'Energi Biomassa',
                'tag'      => 'Bioenergi / Organik',
                'category' => 'Energi Terbarukan',
                'icon'     => 'leaf',
            ],
            'fosil' => [
                'key'      => 'fosil',
                'name'     => 'Bahan Bakar Fosil',
                'tag'      => 'Batubara, Minyak & Gas',
                'category' => 'Energi Tak Terbarukan',
                'icon'     => 'barrel',
            ],
        ];
    }

    /**
     * Daftar tantangan deskripsi & pasangan kunci jawaban (PBI-022 & PBI-023).
     * ID bersifat netral agar kunci jawaban tidak bocor di atribut HTML form.
     *
     * @return array<int, array<string, string>>
     */
    private function challengeItems(): array
    {
        return [
            [
                'id'          => 'clue_1',
                'clue_title'  => 'Radiasi Cahaya & Efek Fotovoltaik',
                'description' => 'Sumber energi terbarukan yang memanfaatkan radiasi sinar surya melalui sel semikonduktor (panel PV) atau PLTS Atap untuk menghasilkan listrik bersih tanpa emisi karbon.',
                'answer'      => 'matahari',
                'explanation' => 'Energi Matahari (Surya) mengubah foton cahaya matahari langsung menjadi arus listrik lewat efek fotovoltaik pada panel surya. Indonesia memiliki potensi radiasi rata-rata 4,8 kWh/m² per hari.',
            ],
            [
                'id'          => 'clue_2',
                'clue_title'  => 'Energi Kinetik Udara & Turbin Rotor',
                'description' => 'Sumber energi terbarukan yang memanfaatkan hembusan udara untuk memutar bilah aerodinamis dan generator listrik, seperti pada PLTB Sidrap dan Jeneponto.',
                'answer'      => 'angin',
                'explanation' => 'Energi Angin (Bayu) mengonversi energi kinetik pergerakan udara menjadi energi mekanik pada poros turbin angin untuk menghasilkan listrik nol emisi karbon.',
            ],
            [
                'id'          => 'clue_3',
                'clue_title'  => 'Aliran Debit Sungai & Energi Potensial',
                'description' => 'Sumber energi terbarukan yang memanfaatkan tinggi jatuh air (head) dan aliran sungai atau waduk untuk memutar turbin pembangkit skala besar (PLTA) maupun pedesaan (PLTMH).',
                'answer'      => 'air',
                'explanation' => 'Energi Air (Hidro) memanfaatkan energi potensial dan kinetik aliran air secara berkelanjutan. PLTA berperan penting menjaga kestabilan beban puncak jaringan kelistrikan.',
            ],
            [
                'id'          => 'clue_4',
                'clue_title'  => 'Uap Panas Alami dari Kerak Bumi',
                'description' => 'Sumber energi terbarukan yang berasal dari reservoir panas di bawah permukaan bumi pada kawasan vulkanik untuk menggerakkan turbin uap pembangkit listrik (PLTP) secara stabil 24 jam.',
                'answer'      => 'panas_bumi',
                'explanation' => 'Energi Panas Bumi (Geotermal) memanfaatkan panas alami dari dalam perut bumi. Karena tidak bergantung pada cuaca, energi ini mampu memasok listrik dasar (baseload) secara konstan.',
            ],
            [
                'id'          => 'clue_5',
                'clue_title'  => 'Pemanfaatan Bahan Organik & Limbah Hayati',
                'description' => 'Sumber energi terbarukan yang diolah dari materi organik seperti limbah pertanian, cangkang sawit, serpihan kayu, atau kotoran ternak menjadi bioenergi, biogas, atau biofuel.',
                'answer'      => 'biomassa',
                'explanation' => 'Energi Biomassa mengubah limbah organik dan hasil hayati menjadi bahan bakar ramah lingkungan atau pembangkit listrik, sekaligus membantu pengelolaan limbah berkelanjutan.',
            ],
            [
                'id'          => 'clue_6',
                'clue_title'  => 'Sumber Terbatas dengan Emisi Karbon Tinggi',
                'description' => 'Sumber energi tak terbarukan berupa batubara, minyak bumi, dan gas alam yang terbentuk dari fosil organisme purba selama jutaan tahun dan menghasilkan emisi gas rumah kaca saat dibakar.',
                'answer'      => 'fosil',
                'explanation' => 'Bahan Bakar Fosil bersifat terbatas (tak terbarukan) dan pembakarannya melepaskan CO₂ penyebab pemanasan global, sehingga perlu dikurangi melalui transisi ke energi bersih (SDG 7).',
            ],
        ];
    }

    /**
     * Menampilkan halaman Mini Game Mencocokkan Sumber Energi (PBI-022).
     */
    public function index(): View
    {
        $challenges = collect($this->challengeItems())->shuffle()->values()->all();
        $energySources = collect($this->energySources())->shuffle()->values()->all();
        $pointsPerCorrect = self::POINTS_PER_CORRECT;

        return view('pages.game-index', compact(
            'challenges',
            'energySources',
            'pointsPerCorrect'
        ));
    }

    /**
     * Memeriksa pasangan jawaban mahasiswa, menghitung skor, dan menampilkan umpan balik (PBI-023 & PBI-024).
     */
    public function submit(Request $request): View
    {
        $sources = $this->energySources();
        $validKeys = array_keys($sources);
        $challenges = $this->challengeItems();

        $rules = [
            'matches' => ['required', 'array'],
        ];
        $messages = [
            'matches.required' => 'Anda wajib mencocokkan seluruh deskripsi dengan sumber energi terlebih dahulu.',
            'matches.array'    => 'Format jawaban permainan tidak valid.',
        ];

        foreach ($challenges as $index => $challenge) {
            $id = $challenge['id'];
            $rules["matches.{$id}"] = ['required', 'string', Rule::in($validKeys)];
            $messages["matches.{$id}.required"] = 'Deskripsi "' . $challenge['clue_title'] . '" belum dipasangkan dengan sumber energi.';
            $messages["matches.{$id}.in"] = 'Pilihan sumber energi untuk "' . $challenge['clue_title'] . '" tidak valid.';
        }

        $validated = $request->validate($rules, $messages);
        $submittedMatches = $validated['matches'];

        $feedbacks = [];
        $correctCount = 0;

        foreach ($challenges as $challenge) {
            $id = $challenge['id'];
            $selectedKey = $submittedMatches[$id];
            $correctKey = $challenge['answer'];
            $isCorrect = $selectedKey === $correctKey;

            if ($isCorrect) {
                $correctCount++;
            }

            $feedbacks[] = [
                'id'              => $id,
                'clue_title'      => $challenge['clue_title'],
                'description'     => $challenge['description'],
                'selected_source' => $sources[$selectedKey],
                'correct_source'  => $sources[$correctKey],
                'is_correct'      => $isCorrect,
                'points'          => $isCorrect ? self::POINTS_PER_CORRECT : 0,
                'explanation'     => $challenge['explanation'],
            ];
        }

        $totalCount = count($challenges);
        $wrongCount = $totalCount - $correctCount;
        $totalScore = $correctCount * self::POINTS_PER_CORRECT;
        $maxScore = $totalCount * self::POINTS_PER_CORRECT;
        $percentage = $totalCount > 0 ? (int) round(($correctCount / $totalCount) * 100) : 0;

        // Integrasi non-intrusif dengan Misi Harian (F-07) jika terdapat misi bertipe 'game' yang aktif
        $missionResult = app(MissionProgressService::class)->recordActivity($request, 'play_game', 1);

        return view('pages.game-result', compact(
            'feedbacks',
            'totalCount',
            'correctCount',
            'wrongCount',
            'totalScore',
            'maxScore',
            'percentage',
            'missionResult'
        ));
    }
}
