<?php

namespace App\Http\Controllers;

use App\Models\EnergyScenario;
use App\Models\EnergyScenarioOption;
use App\Models\EnergyScenarioSubmission;
use App\Services\BadgeAchievementService;
use App\Services\MissionProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EnergyScenarioController extends Controller
{
    /**
     * Daftar tantangan skenario energi untuk mahasiswa (hanya yang dipublikasikan) — PBI-032.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $category = trim((string) $request->query('category', ''));

        $query = EnergyScenario::published()->withCount('options');

        if ($search !== '') {
            $searchTerm = '%' . mb_strtolower($search, 'UTF-8') . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->whereRaw('LOWER(title) LIKE ?', [$searchTerm])
                    ->orWhereRaw('LOWER(description) LIKE ?', [$searchTerm]);
            });
        }

        if ($category !== '') {
            $query->where('category', $category);
        }

        $scenarios = $query->orderByDesc('created_at')->orderByDesc('id')->get();

        // Ambil hasil pengerjaan terakhir milik akun yang sedang login (tidak mencampurkan antar mahasiswa)
        $latestSubmissions = EnergyScenarioSubmission::where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->unique('energy_scenario_id')
            ->keyBy('energy_scenario_id');

        $categories = EnergyScenario::CATEGORIES;

        return view('scenarios.index', compact(
            'scenarios',
            'latestSubmissions',
            'categories',
            'search',
            'category'
        ));
    }

    /**
     * Detail studi kasus energi & pilihan solusi (tanpa menampilkan kunci jawaban) — PBI-032.
     */
    public function show(EnergyScenario $scenario): View
    {
        // Mahasiswa hanya dapat mengakses studi kasus yang sudah dipublikasikan
        if (!$scenario->is_published) {
            abort(404);
        }

        // Hanya muat kolom aman (id, energy_scenario_id, option_label, option_text) agar kunci jawaban tidak terekspos
        $options = $scenario->options()
            ->select(['id', 'energy_scenario_id', 'option_label', 'option_text'])
            ->orderBy('option_label')
            ->get();

        $latestSubmission = EnergyScenarioSubmission::where('user_id', Auth::id())
            ->where('energy_scenario_id', $scenario->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();

        return view('scenarios.show', compact('scenario', 'options', 'latestSubmission'));
    }

    /**
     * Validasi & simpan jawaban pilihan solusi mahasiswa di backend — PBI-032 & PBI-033.
     */
    public function submit(Request $request, EnergyScenario $scenario): RedirectResponse
    {
        if (!$scenario->is_published) {
            abort(404);
        }

        $validated = $request->validate([
            'selected_option_id' => [
                'required',
                'integer',
                Rule::exists('energy_scenario_options', 'id')->where(function ($query) use ($scenario) {
                    $query->where('energy_scenario_id', $scenario->id);
                }),
            ],
        ], [
            'selected_option_id.required' => 'Anda wajib memilih satu solusi sebelum mengirim jawaban.',
            'selected_option_id.integer' => 'Pilihan solusi tidak valid.',
            'selected_option_id.exists' => 'Pilihan solusi tidak valid untuk studi kasus ini.',
        ]);

        // Validasi ulang kepemilikan opsi terhadap studi kasus
        $selectedOption = EnergyScenarioOption::where('energy_scenario_id', $scenario->id)
            ->findOrFail($validated['selected_option_id']);

        $isCorrect = (bool) $selectedOption->is_correct;

        // Simpan jawaban dengan user_id dari akun yang sedang login (tidak pernah mempercayai input frontend)
        $submission = EnergyScenarioSubmission::create([
            'user_id' => Auth::id(),
            'energy_scenario_id' => $scenario->id,
            'selected_option_id' => $selectedOption->id,
            'is_correct' => $isCorrect,
        ]);

        // Perbarui progres misi bertipe tantangan skenario energi (complete_scenario)
        $missionResult = app(MissionProgressService::class)->recordActivity(
            $request,
            'complete_scenario',
            1,
            Auth::user()
        );

        // Validasi & pemberian badge otomatis berdasarkan pengerjaan tantangan energi (F-09)
        $badgeService = app(BadgeAchievementService::class);
        $newBadges = $badgeService->checkAndAwardBadge(
            Auth::user(),
            ['scenarios_completed', 'scenarios_correct']
        );

        $flashParts = [];
        if (!empty($missionResult['ready_to_claim'])) {
            $flashParts[] = 'Syarat misi "' . implode('", "', $missionResult['ready_to_claim']) . '" terpenuhi — silakan klaim XP di halaman Misi Harian!';
        } elseif (!empty($missionResult['updated_count'])) {
            $flashParts[] = 'Progres misi Tantangan Skenario Energi telah diperbarui.';
        }
        if (!empty($newBadges)) {
            $flashParts[] = trim($badgeService->formatAwardMessage($newBadges));
        }

        $redirect = redirect()->route('scenarios.result', $submission);
        if (!empty($flashParts)) {
            $redirect->with('success', implode(' ', $flashParts));
        }

        return $redirect;
    }

    /**
     * Tampilkan halaman hasil pengerjaan dan penjelasan solusi dari database — PBI-033.
     */
    public function result(EnergyScenarioSubmission $submission): View
    {
        // Keamanan: Mahasiswa hanya dapat melihat hasil pengerjaan miliknya sendiri
        if ((int) $submission->user_id !== (int) Auth::id()) {
            abort(403, 'Akses ditolak. Anda hanya dapat melihat hasil pengerjaan milik Anda sendiri.');
        }

        $submission->load(['scenario.options', 'selectedOption']);

        $scenario = $submission->scenario;
        $selectedOption = $submission->selectedOption;

        // Validasi integritas relasi studi kasus & pilihan solusi
        if (
            !$scenario
            || !$selectedOption
            || (int) $selectedOption->energy_scenario_id !== (int) $scenario->id
        ) {
            abort(404);
        }

        $correctOption = $scenario->options->firstWhere('is_correct', true);

        return view('scenarios.result', compact(
            'submission',
            'scenario',
            'selectedOption',
            'correctOption'
        ));
    }
}
