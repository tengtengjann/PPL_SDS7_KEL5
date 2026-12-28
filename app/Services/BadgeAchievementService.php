<?php

namespace App\Services;

use App\Models\Badge;
use App\Models\EnergyScenarioSubmission;
use App\Models\Progress;
use App\Models\QuizResult;
use App\Models\User;
use App\Models\UserBadge;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class BadgeAchievementService
{
    /**
     * Skor minimum lulus kuis (selaras dengan QuizController & LeaderboardController).
     */
    public const QUIZ_PASS_SCORE = 60;

    /**
     * Hitung statistik aktivitas riil mahasiswa dari database (tidak pernah percaya input request).
     *
     * @return array<string, int>
     */
    public function getUserStats(?User $user): array
    {
        $defaults = [];
        foreach (array_keys(Badge::CRITERIA_TYPES) as $type) {
            $defaults[$type] = 0;
        }

        if (!$user) {
            return $defaults;
        }

        return [
            'modules_completed' => Progress::where('user_id', $user->id)
                ->where('status', 'completed')
                ->count(),

            'quizzes_passed' => QuizResult::where('user_id', $user->id)
                ->where('score', '>=', self::QUIZ_PASS_SCORE)
                ->count(),

            'quiz_min_score' => (int) (QuizResult::where('user_id', $user->id)->max('score') ?? 0),

            'scenarios_completed' => EnergyScenarioSubmission::where('user_id', $user->id)
                ->distinct('energy_scenario_id')
                ->count('energy_scenario_id'),

            'scenarios_correct' => EnergyScenarioSubmission::where('user_id', $user->id)
                ->where('is_correct', true)
                ->distinct('energy_scenario_id')
                ->count('energy_scenario_id'),

            'missions_completed' => DB::table('mission_user')
                ->where('user_id', $user->id)
                ->where('is_completed', true)
                ->count(),

            'xp_reached' => max(0, (int) ($user->xp ?? 0)),
        ];
    }

    /**
     * Periksa persyaratan badge aktif dan berikan otomatis jika terpenuhi dan belum pernah dimiliki.
     * Menggunakan transaksi + unique constraint untuk menjamin tidak ada badge ganda.
     *
     * @param  string|list<string>|null  $activityTypes
     * @return list<Badge>
     */
    public function checkAndAwardBadge(User $user, string|array|null $activityTypes = null): array
    {
        $stats = $this->getUserStats($user);

        $query = Badge::active();

        if (is_string($activityTypes)) {
            $query->where('criteria_type', $activityTypes);
        } elseif (is_array($activityTypes) && !empty($activityTypes)) {
            $query->whereIn('criteria_type', $activityTypes);
        }

        $activeBadges = $query->orderBy('criteria_value', 'asc')->get();
        if ($activeBadges->isEmpty()) {
            return [];
        }

        $ownedBadgeIds = UserBadge::where('user_id', $user->id)
            ->pluck('badge_id')
            ->all();

        $newlyAwarded = [];

        foreach ($activeBadges as $badge) {
            if (in_array($badge->id, $ownedBadgeIds, true)) {
                continue;
            }

            $currentValue = $stats[$badge->criteria_type] ?? 0;
            if ($currentValue < (int) $badge->criteria_value) {
                continue;
            }

            try {
                $awarded = DB::transaction(function () use ($user, $badge) {
                    $record = UserBadge::firstOrCreate(
                        [
                            'user_id'  => $user->id,
                            'badge_id' => $badge->id,
                        ],
                        [
                            'earned_at' => now(),
                        ]
                    );

                    return $record->wasRecentlyCreated;
                });

                if ($awarded) {
                    $ownedBadgeIds[] = $badge->id;
                    $newlyAwarded[] = $badge;
                }
            } catch (UniqueConstraintViolationException|QueryException $e) {
                // Jika terjadi race condition paralel pada unique(user_id, badge_id), abaikan duplikasi secara aman
                if ($e instanceof UniqueConstraintViolationException) {
                    continue;
                }
                throw $e;
            }
        }

        return $newlyAwarded;
    }

    /**
     * Format pesan flash ketika satu atau lebih badge baru berhasil diraih.
     *
     * @param  list<Badge>  $newBadges
     */
    public function formatAwardMessage(array $newBadges): string
    {
        if (empty($newBadges)) {
            return '';
        }

        $names = collect($newBadges)->pluck('name')->implode(', ');

        return count($newBadges) === 1
            ? " Badge baru diraih: {$names}!"
            : " " . count($newBadges) . " badge baru diraih: {$names}!";
    }
}
