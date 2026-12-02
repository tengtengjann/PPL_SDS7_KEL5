<?php

namespace App\Http\Controllers;

use App\Models\EnergyScenario;
use App\Models\EnergyScenarioOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EnergyScenarioAdminController extends Controller
{
    /**
     * Daftar seluruh studi kasus energi untuk panel Organisasi SRE (PBI-031).
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $category = trim((string) $request->query('category', ''));
        $status = trim((string) $request->query('status', ''));

        $query = EnergyScenario::query()
            ->with(['creator', 'correctOption'])
            ->withCount(['options', 'submissions']);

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

        if ($status === 'published') {
            $query->where('is_published', true);
        } elseif ($status === 'draft') {
            $query->where('is_published', false);
        }

        $scenarios = $query->orderByDesc('updated_at')->orderByDesc('id')->get();

        $stats = [
            'total' => EnergyScenario::count(),
            'published' => EnergyScenario::where('is_published', true)->count(),
            'draft' => EnergyScenario::where('is_published', false)->count(),
        ];

        $categories = EnergyScenario::CATEGORIES;

        return view('pages.admin.scenario-index', compact(
            'scenarios',
            'stats',
            'categories',
            'search',
            'category',
            'status'
        ));
    }

    /**
     * Form tambah studi kasus energi baru (PBI-031).
     */
    public function create(): View
    {
        return view('pages.admin.scenario-form', [
            'scenario' => null,
            'isEditing' => false,
            'categories' => EnergyScenario::CATEGORIES,
        ]);
    }

    /**
     * Simpan studi kasus energi beserta pilihan solusi dan penjelasan (PBI-031).
     */
    public function store(Request $request): RedirectResponse
    {
        [$validated, $normalizedOptions, $correctIndex] = $this->validateScenarioRequest($request);

        $scenario = DB::transaction(function () use ($validated, $normalizedOptions, $correctIndex) {
            $scenario = EnergyScenario::create([
                'title' => $validated['title'],
                'category' => $validated['category'],
                'description' => $validated['description'],
                'is_published' => (bool) ($validated['is_published'] ?? false),
                'created_by' => Auth::id(),
            ]);

            foreach ($normalizedOptions as $idx => $optionData) {
                $scenario->options()->create([
                    'option_label' => chr(65 + $idx), // A, B, C, ...
                    'option_text' => $optionData['option_text'],
                    'is_correct' => $idx === $correctIndex,
                    'explanation' => $optionData['explanation'],
                ]);
            }

            return $scenario;
        });

        return redirect()
            ->route('admin.scenarios.index')
            ->with('success', 'Studi kasus "' . $scenario->title . '" berhasil ditambahkan!');
    }

    /**
     * Form edit studi kasus energi (PBI-031).
     */
    public function edit(EnergyScenario $scenario): View
    {
        $scenario->load('options');

        return view('pages.admin.scenario-form', [
            'scenario' => $scenario,
            'isEditing' => true,
            'categories' => EnergyScenario::CATEGORIES,
        ]);
    }

    /**
     * Perbarui studi kasus energi, pilihan solusi, jawaban benar, penjelasan, dan status publikasi (PBI-031).
     */
    public function update(Request $request, EnergyScenario $scenario): RedirectResponse
    {
        [$validated, $normalizedOptions, $correctIndex] = $this->validateScenarioRequest($request);

        DB::transaction(function () use ($scenario, $validated, $normalizedOptions, $correctIndex) {
            $scenario->update([
                'title' => $validated['title'],
                'category' => $validated['category'],
                'description' => $validated['description'],
                'is_published' => (bool) ($validated['is_published'] ?? false),
            ]);

            $existingOptions = $scenario->options()->get()->keyBy('id');
            $retainedIds = [];

            foreach ($normalizedOptions as $idx => $optionData) {
                $payload = [
                    'option_label' => chr(65 + $idx),
                    'option_text' => $optionData['option_text'],
                    'is_correct' => $idx === $correctIndex,
                    'explanation' => $optionData['explanation'],
                ];

                $optionId = isset($optionData['id']) ? (int) $optionData['id'] : null;

                // Hanya perbarui opsi jika ID benar-benar milik studi kasus ini
                if ($optionId && $existingOptions->has($optionId)) {
                    $existingOptions->get($optionId)->update($payload);
                    $retainedIds[] = $optionId;
                } else {
                    $created = $scenario->options()->create($payload);
                    $retainedIds[] = $created->id;
                }
            }

            // Hapus pilihan yang dihapus oleh Organisasi SRE
            $scenario->options()
                ->whereNotIn('id', $retainedIds)
                ->delete();
        });

        return redirect()
            ->route('admin.scenarios.index')
            ->with('success', 'Studi kasus "' . $scenario->title . '" berhasil diperbarui!');
    }

    /**
     * Ubah cepat status publikasi (Draft <-> Dipublikasikan).
     */
    public function togglePublish(EnergyScenario $scenario): RedirectResponse
    {
        if (!$scenario->is_published) {
            $optionCount = $scenario->options()->count();
            $hasCorrect = $scenario->options()->where('is_correct', true)->exists();

            if ($optionCount < 2 || !$hasCorrect) {
                return redirect()
                    ->route('admin.scenarios.edit', $scenario)
                    ->with('error', 'Studi kasus harus memiliki minimal 2 pilihan solusi dan 1 solusi benar sebelum dipublikasikan.');
            }
        }

        $scenario->update([
            'is_published' => !$scenario->is_published,
        ]);

        $statusLabel = $scenario->is_published ? 'dipublikasikan' : 'dikembalikan ke draft';

        return redirect()
            ->route('admin.scenarios.index')
            ->with('success', 'Studi kasus "' . $scenario->title . '" berhasil ' . $statusLabel . '.');
    }

    /**
     * Hapus studi kasus energi beserta pilihan solusi dan riwayat pengerjaan terkait.
     */
    public function destroy(EnergyScenario $scenario): RedirectResponse
    {
        $title = $scenario->title;
        $scenario->delete();

        return redirect()
            ->route('admin.scenarios.index')
            ->with('success', 'Studi kasus "' . $title . '" berhasil dihapus.');
    }

    /**
     * Validasi terpusat untuk store & update studi kasus energi.
     *
     * @return array{0: array<string, mixed>, 1: list<array<string, mixed>>, 2: int}
     */
    private function validateScenarioRequest(Request $request): array
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'description' => 'required|string|max:5000',
            'is_published' => 'nullable|boolean',
            'options' => 'required|array|min:2|max:6',
            'options.*.id' => 'nullable|integer',
            'options.*.option_text' => 'required|string|max:1000',
            'options.*.explanation' => 'required|string|max:2000',
            'correct_option' => 'required',
        ], [
            'title.required' => 'Judul studi kasus wajib diisi.',
            'category.required' => 'Kategori energi wajib dipilih.',
            'description.required' => 'Deskripsi permasalahan wajib diisi.',
            'options.required' => 'Pilihan solusi wajib ditambahkan.',
            'options.min' => 'Tambahkan minimal 2 pilihan solusi.',
            'options.max' => 'Maksimal 6 pilihan solusi per studi kasus.',
            'options.*.option_text.required' => 'Teks pilihan solusi tidak boleh kosong.',
            'options.*.explanation.required' => 'Penjelasan untuk setiap pilihan solusi wajib diisi.',
            'correct_option.required' => 'Pilih satu solusi yang benar.',
        ]);

        $rawOptions = $validated['options'];
        $selectedKey = (string) $request->input('correct_option');

        $normalizedOptions = [];
        $correctIndex = null;

        foreach ($rawOptions as $originalKey => $optionData) {
            $currentIndex = count($normalizedOptions);
            if ((string) $originalKey === $selectedKey) {
                $correctIndex = $currentIndex;
            }
            $normalizedOptions[] = [
                'id' => $optionData['id'] ?? null,
                'option_text' => trim((string) $optionData['option_text']),
                'explanation' => trim((string) $optionData['explanation']),
            ];
        }

        if ($correctIndex === null) {
            throw ValidationException::withMessages([
                'correct_option' => 'Pilihan solusi benar yang dipilih tidak valid.',
            ]);
        }

        return [$validated, $normalizedOptions, $correctIndex];
    }
}
