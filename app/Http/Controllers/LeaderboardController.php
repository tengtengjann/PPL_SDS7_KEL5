<?php

namespace App\Http\Controllers;

use App\Models\Achievement;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    /**
     * XP yang diberikan setiap kali lulus kuis (selaras dengan QuizController::submit).
     */
    private const QUIZ_PASS_XP = 50;

    /**
     * Batas skor minimum lulus kuis (selaras dengan QuizController::submit).
     */
    private const QUIZ_PASS_SCORE = 60;

    /**
     * Menampilkan halaman atau respons JSON Papan Peringkat (Leaderboard) Mahasiswa.
     *
     * Memenuhi:
     * - PBI-028: Mengurutkan pengguna ber-role 'mahasiswa' berdasarkan total XP tertinggi (ORDER BY xp DESC).
     * - PBI-029: Menghitung dan menampilkan akumulasi total XP terkini sesuai riwayat aktivitas database.
     * - PBI-030: Menghitung posisi/peringkat akun yang sedang login (Auth::user()) sesuai urutan XP.
     */
    public function index(Request $request): View|JsonResponse
    {
        $rawLimit = $request->query('limit');
        $limit = null;

        if ($rawLimit !== null && $rawLimit !== '' && strtolower((string) $rawLimit) !== 'all' && strtolower((string) $rawLimit) !== 'semua') {
            $parsedLimit = (int) $rawLimit;
            if ($parsedLimit > 0) {
                $limit = min($parsedLimit, 100);
            }
        }

        $authUser = Auth::user();
        $achievements = Achievement::orderBy('xp_threshold', 'desc')->get();

        // Ambil seluruh mahasiswa beserta agregat riwayat aktivitas XP dari database (tanpa N+1)
        $rankedStudents = $this->buildRankedLeaderboard($authUser, $achievements);

        $totalParticipants = $rankedStudents->count();
        $highestXp = $totalParticipants > 0 ? (int) $rankedStudents->max('total_xp') : 0;
        $totalXpPool = (int) $rankedStudents->sum('total_xp');
        $averageXp = $totalParticipants > 0 ? (int) round($totalXpPool / $totalParticipants) : 0;

        // Potong tampilan sesuai parameter ?limit= jika diminta, namun posisi Auth::user() tetap dari daftar penuh
        $displayedLeaderboard = $limit !== null
            ? $rankedStudents->take($limit)->values()
            : $rankedStudents->values();

        $topThree = $rankedStudents->take(3)->values();

        // Kalkulasi posisi & ringkasan akun yang sedang login (PBI-030)
        $currentUserSummary = $this->buildCurrentUserSummary($authUser, $rankedStudents, $achievements, $displayedLeaderboard);

        $meta = [
            'total_participants' => $totalParticipants,
            'displayed_count'    => $displayedLeaderboard->count(),
            'limit'              => $limit,
            'highest_xp'         => $highestXp,
            'average_xp'         => $averageXp,
            'total_xp_pool'      => $totalXpPool,
            'sorted_by'          => 'xp_desc',
        ];

        // Respons JSON jika diminta via Accept: application/json, AJAX, /api/*, atau ?format=json
        if ($request->expectsJson() || $request->ajax() || $request->is('api/*') || $request->query('format') === 'json') {
            return response()->json([
                'success'      => true,
                'data'         => $displayedLeaderboard->all(),
                'current_user' => $currentUserSummary,
                'meta'         => $meta,
            ]);
        }

        return view('pages.peringkat-index', [
            'leaderboard'        => $displayedLeaderboard,
            'topThree'           => $topThree,
            'currentUserSummary' => $currentUserSummary,
            'meta'               => $meta,
        ]);
    }

    /**
     * Mengambil dan mengurutkan daftar mahasiswa beserta akumulasi XP dan peringkat.
     *
     * @param  \Illuminate\Support\Collection<int, Achievement>  $achievements
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function buildRankedLeaderboard(?User $authUser, Collection $achievements): Collection
    {
        $missionsXpSub = DB::table('mission_user')
            ->join('missions', 'missions.id', '=', 'mission_user.mission_id')
            ->selectRaw('COALESCE(SUM(missions.xp_reward), 0)')
            ->whereColumn('mission_user.user_id', 'users.id')
            ->where('mission_user.xp_claimed', true);

        $quizzesXpSub = DB::table('quiz_results')
            ->selectRaw('COALESCE(COUNT(*), 0) * ?', [self::QUIZ_PASS_XP])
            ->whereColumn('quiz_results.user_id', 'users.id')
            ->where('quiz_results.score', '>=', self::QUIZ_PASS_SCORE);

        $completedMissionsSub = DB::table('mission_user')
            ->selectRaw('COUNT(*)')
            ->whereColumn('mission_user.user_id', 'users.id')
            ->where('mission_user.is_completed', true);

        $passedQuizzesSub = DB::table('quiz_results')
            ->selectRaw('COUNT(*)')
            ->whereColumn('quiz_results.user_id', 'users.id')
            ->where('quiz_results.score', '>=', self::QUIZ_PASS_SCORE);

        $completedMaterialsSub = DB::table('progress')
            ->selectRaw('COUNT(*)')
            ->whereColumn('progress.user_id', 'users.id')
            ->where('progress.status', 'completed');

        $students = User::query()
            ->where('role', 'mahasiswa')
            ->select(['users.id', 'users.name', 'users.role', 'users.xp'])
            ->selectSub($missionsXpSub, 'missions_xp')
            ->selectSub($quizzesXpSub, 'quizzes_xp')
            ->selectSub($completedMissionsSub, 'completed_missions_count')
            ->selectSub($passedQuizzesSub, 'passed_quizzes_count')
            ->selectSub($completedMaterialsSub, 'completed_materials_count')
            ->orderByDesc('users.xp')
            ->orderBy('users.name', 'asc')
            ->orderBy('users.id', 'asc')
            ->get();

        // Hitung akumulasi total XP terkini (sinkron antara kolom users.xp dan riwayat aktivitas DB)
        $mapped = $students->map(function (User $student) use ($authUser, $achievements) {
            $storedXp = max(0, (int) ($student->xp ?? 0));
            $missionsXp = max(0, (int) ($student->missions_xp ?? 0));
            $quizzesXp = max(0, (int) ($student->quizzes_xp ?? 0));
            $activityXp = $missionsXp + $quizzesXp;

            // Pastikan XP yang tercatat pada riwayat aktivitas (misi diklaim + kuis lulus) tetap tercermin
            $totalXp = max($storedXp, $activityXp);
            $badge = $this->resolveBadgeName($totalXp, $achievements);

            return [
                'id'              => (int) $student->id,
                'name'            => $student->name,
                'role'            => $student->role,
                'xp'              => $totalXp,
                'total_xp'        => $totalXp,
                'stored_xp'       => $storedXp,
                'formatted_xp'    => $this->formatXp($totalXp),
                'badge'           => $badge,
                'is_current_user' => $authUser !== null && (int) $student->id === (int) $authUser->id,
                'activity'        => [
                    'xp_from_missions'          => $missionsXp,
                    'xp_from_quizzes'           => $quizzesXp,
                    'xp_recorded_activities'    => $activityXp,
                    'completed_materials_count' => (int) ($student->completed_materials_count ?? 0),
                    'completed_missions_count'  => (int) ($student->completed_missions_count ?? 0),
                    'passed_quizzes_count'      => (int) ($student->passed_quizzes_count ?? 0),
                ],
            ];
        });

        // Pastikan urutan final selalu konsisten berdasarkan total_xp DESC, lalu nama ASC, lalu id ASC
        $sorted = $mapped->sort(function (array $a, array $b) {
            if ($a['total_xp'] !== $b['total_xp']) {
                return $b['total_xp'] <=> $a['total_xp'];
            }
            $nameCmp = strcasecmp($a['name'], $b['name']);
            if ($nameCmp !== 0) {
                return $nameCmp;
            }
            return $a['id'] <=> $b['id'];
        })->values();

        // Tetapkan nomor urut peringkat (standard competition ranking: 1, 2, 2, 4)
        $previousXp = null;
        $currentRank = 0;

        return $sorted->values()->map(function (array $entry, int $index) use (&$previousXp, &$currentRank) {
            if ($previousXp === null || $entry['total_xp'] !== $previousXp) {
                $currentRank = $index + 1;
                $previousXp = $entry['total_xp'];
            }

            $entry['rank'] = $currentRank;

            return $entry;
        });
    }

    /**
     * Membangun ringkasan posisi akun yang sedang login (PBI-030).
     *
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $rankedStudents
     * @param  \Illuminate\Support\Collection<int, Achievement>           $achievements
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $displayedLeaderboard
     * @return array<string, mixed>|null
     */
    private function buildCurrentUserSummary(
        ?User $authUser,
        Collection $rankedStudents,
        Collection $achievements,
        Collection $displayedLeaderboard
    ): ?array {
        if (!$authUser) {
            return null;
        }

        $entry = $rankedStudents->firstWhere('id', (int) $authUser->id);

        if ($entry !== null) {
            $isVisibleInTable = $displayedLeaderboard->contains('id', $entry['id']);

            return array_merge($entry, [
                'is_authenticated' => true,
                'is_mahasiswa'     => true,
                'in_leaderboard'   => true,
                'visible_in_table' => $isVisibleInTable,
                'summary_text'     => 'Peringkat Anda: #' . $entry['rank'] . ' — ' . $entry['formatted_xp'] . ' XP',
            ]);
        }

        // Pengguna login non-mahasiswa (misalnya Admin SRE)
        $storedXp = max(0, (int) ($authUser->xp ?? 0));
        $formattedXp = $this->formatXp($storedXp);

        return [
            'is_authenticated' => true,
            'is_mahasiswa'     => $authUser->role === 'mahasiswa',
            'in_leaderboard'   => false,
            'visible_in_table' => false,
            'rank'             => null,
            'id'               => (int) $authUser->id,
            'name'             => $authUser->name,
            'role'             => $authUser->role,
            'xp'               => $storedXp,
            'total_xp'         => $storedXp,
            'formatted_xp'     => $formattedXp,
            'badge'            => $this->resolveBadgeName($storedXp, $achievements),
            'summary_text'     => null,
            'note'             => 'Papan peringkat ini menampilkan khusus pengguna dengan role Mahasiswa.',
            'activity'         => null,
        ];
    }

    /**
     * Tentukan nama badge berdasarkan ambang batas XP tertinggi yang telah dicapai.
     *
     * @param  \Illuminate\Support\Collection<int, Achievement>  $achievements
     */
    private function resolveBadgeName(int $xp, Collection $achievements): string
    {
        $matched = $achievements->first(fn (Achievement $ach) => (int) $ach->xp_threshold <= $xp);

        return $matched ? $matched->name : 'Energy Beginner';
    }

    /**
     * Format angka XP dengan pemisah ribuan titik (format Indonesia).
     */
    private function formatXp(int $xp): string
    {
        return number_format($xp, 0, ',', '.');
    }
}
