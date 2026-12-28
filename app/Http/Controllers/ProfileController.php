<?php

namespace App\Http\Controllers;

use App\Models\Badge;
use App\Models\UserBadge;
use App\Services\BadgeAchievementService;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    /**
     * Menampilkan halaman profil mahasiswa yang sedang login (PBI-027).
     * Data profil & pencapaian badge hanya diambil dari Auth::user() — bukan dari parameter request.
     */
    public function index(BadgeAchievementService $badgeService)
    {
        $user = Auth::user();

        // Sinkronisasi otomatis badge yang memenuhi syarat sebelum ditampilkan
        $badgeService->checkAndAwardBadge($user);

        // Hanya tampilkan badge yang SUDAH diperoleh oleh mahasiswa ini
        $earnedBadges = UserBadge::where('user_id', $user->id)
            ->with('badge')
            ->whereHas('badge')
            ->orderByDesc('earned_at')
            ->orderByDesc('id')
            ->get();

        $totalBadges = Badge::active()->count();

        return view('pages.profil-index', compact('user', 'earnedBadges', 'totalBadges'));
    }
}
