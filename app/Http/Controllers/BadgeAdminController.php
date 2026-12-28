<?php

namespace App\Http\Controllers;

use App\Models\Badge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BadgeAdminController extends Controller
{
    /**
     * Dashboard manajemen badge untuk Organisasi SRE (PBI-026).
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $category = trim((string) $request->query('category', ''));
        $criteriaType = trim((string) $request->query('criteria_type', ''));
        $status = strtolower(trim((string) $request->query('status', '')));

        $query = Badge::withCount('users');

        if ($search !== '') {
            $searchTerm = '%' . mb_strtolower($search, 'UTF-8') . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->whereRaw('LOWER(name) LIKE ?', [$searchTerm])
                  ->orWhereRaw('LOWER(description) LIKE ?', [$searchTerm]);
            });
        }

        if ($category !== '') {
            $query->where('category', $category);
        }

        if ($criteriaType !== '') {
            $query->where('criteria_type', $criteriaType);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $badges = $query
            ->orderBy('category')
            ->orderBy('criteria_type')
            ->orderBy('criteria_value')
            ->get();

        $allBadges = Badge::withCount('users')->get();
        $stats = [
            'total'         => $allBadges->count(),
            'active'        => $allBadges->where('is_active', true)->count(),
            'inactive'      => $allBadges->where('is_active', false)->count(),
            'total_awarded' => (int) $allBadges->sum('users_count'),
        ];

        $categories = Badge::CATEGORIES;
        $criteriaTypes = Badge::CRITERIA_TYPES;

        return view('pages.admin.badge-index', compact(
            'badges',
            'stats',
            'categories',
            'criteriaTypes',
            'search',
            'category',
            'criteriaType',
            'status'
        ));
    }

    /**
     * Form tambah badge baru (PBI-026).
     */
    public function create(): View
    {
        return view('pages.admin.badge-form', [
            'badge'         => null,
            'isEditing'     => false,
            'categories'    => Badge::CATEGORIES,
            'criteriaTypes' => Badge::CRITERIA_TYPES,
            'iconOptions'   => Badge::ICON_OPTIONS,
        ]);
    }

    /**
     * Simpan badge baru ke database dengan validasi penuh (PBI-026).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateBadge($request);

        $badge = Badge::create($validated);

        return redirect()->route('admin.badges.index')
            ->with('success', 'Badge "' . $badge->name . '" berhasil ditambahkan!');
    }

    /**
     * Form edit badge (PBI-026).
     */
    public function edit(Badge $badge): View
    {
        return view('pages.admin.badge-form', [
            'badge'         => $badge,
            'isEditing'     => true,
            'categories'    => Badge::CATEGORIES,
            'criteriaTypes' => Badge::CRITERIA_TYPES,
            'iconOptions'   => Badge::ICON_OPTIONS,
        ]);
    }

    /**
     * Perbarui informasi & persyaratan badge (PBI-026).
     */
    public function update(Request $request, Badge $badge): RedirectResponse
    {
        $validated = $this->validateBadge($request);

        $badge->update($validated);

        return redirect()->route('admin.badges.index')
            ->with('success', 'Badge "' . $badge->name . '" berhasil diperbarui!');
    }

    /**
     * Aktifkan / nonaktifkan badge tanpa menghapus riwayat perolehan mahasiswa.
     */
    public function toggleActive(Badge $badge): RedirectResponse
    {
        $badge->update([
            'is_active' => !$badge->is_active,
        ]);

        $statusText = $badge->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.badges.index')
            ->with('success', 'Badge "' . $badge->name . '" berhasil ' . $statusText . '.');
    }

    /**
     * Hapus badge beserta catatan pivot terkait.
     */
    public function destroy(Badge $badge): RedirectResponse
    {
        $name = $badge->name;
        $badge->delete();

        return redirect()->route('admin.badges.index')
            ->with('success', 'Badge "' . $name . '" berhasil dihapus.');
    }

    /**
     * Validasi input badge secara ketat (mencegah mass assignment & data tidak valid).
     *
     * @return array<string, mixed>
     */
    private function validateBadge(Request $request): array
    {
        $criteriaType = (string) $request->input('criteria_type', '');
        $valueRules = ['required', 'integer', 'min:1'];

        $maxAllowed = Badge::CRITERIA_TYPES[$criteriaType]['max'] ?? null;
        if ($maxAllowed !== null) {
            $valueRules[] = 'max:' . $maxAllowed;
        }

        $validated = $request->validate([
            'name'           => ['required', 'string', 'max:255'],
            'category'       => ['required', 'string', Rule::in(Badge::CATEGORIES)],
            'description'    => ['nullable', 'string', 'max:1000'],
            'icon'           => ['required', 'string', 'max:50'],
            'criteria_type'  => ['required', 'string', Rule::in(array_keys(Badge::CRITERIA_TYPES))],
            'criteria_value' => $valueRules,
            'is_active'      => ['nullable', 'boolean'],
        ], [
            'name.required'           => 'Nama badge wajib diisi.',
            'name.max'                => 'Nama badge maksimal 255 karakter.',
            'category.required'       => 'Kategori badge wajib dipilih.',
            'category.in'             => 'Kategori badge tidak valid.',
            'description.max'         => 'Deskripsi badge maksimal 1000 karakter.',
            'icon.required'           => 'Ikon badge wajib dipilih.',
            'icon.max'                => 'Kode ikon maksimal 50 karakter.',
            'criteria_type.required'  => 'Jenis persyaratan wajib dipilih.',
            'criteria_type.in'        => 'Jenis persyaratan tidak valid.',
            'criteria_value.required' => 'Target pencapaian wajib diisi.',
            'criteria_value.integer'  => 'Target pencapaian harus berupa bilangan bulat.',
            'criteria_value.min'      => 'Target pencapaian minimal bernilai 1.',
            'criteria_value.max'      => 'Target pencapaian untuk jenis persyaratan ini maksimal ' . ($maxAllowed ?? 100) . '.',
        ]);

        return [
            'name'           => trim($validated['name']),
            'category'       => $validated['category'],
            'description'    => isset($validated['description']) ? trim($validated['description']) : null,
            'icon'           => trim($validated['icon']),
            'criteria_type'  => $validated['criteria_type'],
            'criteria_value' => (int) $validated['criteria_value'],
            'is_active'      => $request->boolean('is_active', true),
        ];
    }
}
