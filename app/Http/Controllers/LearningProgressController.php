<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Progress;
use App\Services\BadgeAchievementService;
use App\Services\MissionProgressService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LearningProgressController extends Controller
{
    /**
     * Menampilkan halaman Learning Progress mahasiswa yang sedang login.
     * Menampilkan seluruh materi beserta status penyelesaian per user.
     */
    public function index()
    {
        $user = Auth::user();

        // Ambil seluruh materi
        $materials = Material::orderBy('category')->orderBy('title')->get();

        // Ambil progress milik user yang login saja (key by material_id untuk lookup cepat)
        $userProgress = Progress::where('user_id', $user->id)
            ->get()
            ->keyBy('material_id');

        $totalMaterials = $materials->count();
        $completedCount = $userProgress->where('status', 'completed')->count();
        $notCompletedCount = $totalMaterials - $completedCount;
        $percentage = $totalMaterials > 0
            ? round(($completedCount / $totalMaterials) * 100)
            : 0;

        return view('pages.learning-progress', compact(
            'user',
            'materials',
            'userProgress',
            'totalMaterials',
            'completedCount',
            'notCompletedCount',
            'percentage'
        ));
    }

    /**
     * Menandai materi sebagai selesai (completed) untuk user yang login.
     */
    public function markComplete(Request $request, $materialId, MissionProgressService $missionProgressService)
    {
        $user = Auth::user();

        // Pastikan materi ada
        $material = Material::findOrFail($materialId);

        $wasAlreadyCompleted = Progress::where('user_id', $user->id)
            ->where('material_id', $material->id)
            ->where('status', 'completed')
            ->exists();

        Progress::updateOrCreate(
            [
                'user_id' => $user->id,
                'material_id' => $material->id,
            ],
            [
                'status' => 'completed',
            ]
        );

        if (!$wasAlreadyCompleted) {
            $missionProgressService->recordActivity(
                $request,
                'read_material',
                1,
                $user,
                $material->category
            );
        }

        // Validasi & pemberian badge otomatis (F-09)
        $badgeService = app(BadgeAchievementService::class);
        $newBadges = $badgeService->checkAndAwardBadge($user, ['modules_completed']);
        $message = 'Materi "' . $material->title . '" berhasil ditandai selesai! Progres misi harian terkait juga diperbarui.'
            . $badgeService->formatAwardMessage($newBadges);

        return redirect()->route('learning-progress.index')
            ->with('success', $message);
    }
}
