<?php

namespace App\Http\Controllers;

use App\Models\Badge;
use App\Models\User;
use App\Models\UserBadge;
use App\Services\BadgeAchievementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BadgeController extends Controller
{
    public function __construct(
        private readonly BadgeAchievementService $badgeService
    ) {
    }

    /**
     * Halaman Daftar Badge Mahasiswa (PBI-025).
     * Menampilkan seluruh badge aktif dengan status (Sudah Diperoleh / Belum Diperoleh),
     * kategori, ikon, deskripsi, persyaratan, dan progres pencapaian.
     */
    public function index(Request $request): View
    {
        $category = trim((string) $request->query('category', ''));
        $status = strtolower(trim((string) $request->query('status', '')));

        $earnedBadgeIds = [];
        $earnedBadges = collect();
        $newBadges = [];

        $user = Auth::user();
        if ($user) {
            // Sinkronisasi otomatis badge berdasarkan aktivitas riil di database (tanpa duplikasi)
            $newBadges = $this->badgeService->checkAndAwardBadge($user);

            $earnedBadges = UserBadge::where('user_id', $user->id)
                ->with('badge')
                ->whereHas('badge')
                ->get()
                ->keyBy('badge_id');

            $earnedBadgeIds = $earnedBadges->keys()->map(fn ($id) => (int) $id)->all();
        }

        $userStats = $this->badgeService->getUserStats($user);

        // Ambil seluruh badge aktif sebagai acuan statistik & filter
        $allActiveBadges = Badge::active()
            ->orderBy('category')
            ->orderBy('criteria_type')
            ->orderBy('criteria_value')
            ->get();

        $totalActiveCount = $allActiveBadges->count();
        $earnedActiveCount = $allActiveBadges->whereIn('id', $earnedBadgeIds)->count();

        // Terapkan filter kategori & status
        $badges = $allActiveBadges->filter(function (Badge $badge) use ($category, $status, $earnedBadgeIds) {
            if ($category !== '' && strcasecmp($badge->category, $category) !== 0) {
                return false;
            }
            if ($status === 'earned' && !in_array((int) $badge->id, $earnedBadgeIds, true)) {
                return false;
            }
            if ($status === 'locked' && in_array((int) $badge->id, $earnedBadgeIds, true)) {
                return false;
            }
            return true;
        })->values();

        // Kategori yang tersedia pada katalog aktif
        $categories = array_values(array_unique(array_merge(
            $allActiveBadges->pluck('category')->filter()->all()
        )));

        return view('pages.badge-index', compact(
            'badges',
            'earnedBadgeIds',
            'earnedBadges',
            'userStats',
            'categories',
            'category',
            'status',
            'totalActiveCount',
            'earnedActiveCount',
            'newBadges'
        ));
    }

    /**
     * Wrapper kompatibilitas untuk memanggil validasi & pemberian badge otomatis.
     *
     * @param  string|list<string>|null  $activityType
     * @return list<Badge>
     */
    public function checkAndAwardBadge(User $user, string|array|null $activityType = null): array
    {
        return $this->badgeService->checkAndAwardBadge($user, $activityType);
    }
}
