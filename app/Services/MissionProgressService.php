<?php

namespace App\Services;

use App\Models\Mission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MissionProgressService
{
    /**
     * Pemetaan tipe aktivitas pengguna ke kolom task_type pada tabel missions.
     */
    private const ACTIVITY_TO_TASK_TYPE = [
        'read_material'     => 'material',
        'material'          => 'material',
        'complete_quiz'     => 'quiz',
        'quiz'              => 'quiz',
        'complete_scenario' => 'scenario',
        'scenario'          => 'scenario',
        'play_game'         => 'game',
        'game'              => 'game',
    ];

    /**
     * Menambah current_progress pada seluruh misi aktif yang sesuai dengan tipe aktivitas (dan kategori bila ditentukan).
     * Progres dibatasi hingga target_count dan TIDAK otomatis mengklaim XP (user tetap klik Klaim XP di /misi).
     *
     * @return array{updated_count: int, ready_to_claim: array<int, string>}
     */
    public function recordActivity(
        Request $request,
        string $activityType,
        int $increment = 1,
        ?User $user = null,
        ?string $category = null
    ): array {
        $taskType = self::ACTIVITY_TO_TASK_TYPE[$activityType] ?? null;
        if (!$taskType || $increment <= 0) {
            return ['updated_count' => 0, 'ready_to_claim' => []];
        }

        $missions = Mission::active()
            ->where('task_type', $taskType)
            ->orderBy('id')
            ->get()
            ->filter(function (Mission $mission) use ($category) {
                if (empty($mission->task_category)) {
                    return true;
                }

                if ($category === null || trim($category) === '') {
                    return false;
                }

                return mb_strtolower(trim($mission->task_category), 'UTF-8') === mb_strtolower(trim($category), 'UTF-8');
            })
            ->values();

        if ($missions->isEmpty()) {
            return ['updated_count' => 0, 'ready_to_claim' => []];
        }

        $actor = $user ?? Auth::user();
        $updatedCount = 0;
        $readyToClaim = [];

        if ($actor) {
            DB::transaction(function () use ($actor, $missions, $increment, &$updatedCount, &$readyToClaim) {
                $now = now();

                foreach ($missions as $mission) {
                    $target = max(1, (int) ($mission->target_count ?? 1));

                    $existing = DB::table('mission_user')
                        ->where('user_id', $actor->id)
                        ->where('mission_id', $mission->id)
                        ->lockForUpdate()
                        ->first();

                    if ($existing && $existing->xp_claimed) {
                        continue;
                    }

                    $current = (int) ($existing->current_progress ?? 0);
                    if ($current >= $target) {
                        $readyToClaim[] = $mission->title;
                        continue;
                    }

                    $newProgress = min($target, $current + $increment);

                    if ($existing) {
                        DB::table('mission_user')
                            ->where('id', $existing->id)
                            ->update([
                                'current_progress' => $newProgress,
                                'updated_at'       => $now,
                            ]);
                    } else {
                        DB::table('mission_user')->insert([
                            'user_id'          => $actor->id,
                            'mission_id'       => $mission->id,
                            'current_progress' => $newProgress,
                            'is_completed'     => false,
                            'xp_claimed'       => false,
                            'completed_at'     => null,
                            'created_at'       => $now,
                            'updated_at'       => $now,
                        ]);
                    }

                    $updatedCount++;

                    if ($newProgress >= $target) {
                        $readyToClaim[] = $mission->title;
                    }
                }
            });
        } else {
            $guestMissions = $request->session()->get('guest_missions', []);

            foreach ($missions as $mission) {
                $target = max(1, (int) ($mission->target_count ?? 1));
                $record = $guestMissions[$mission->id] ?? [
                    'current_progress' => 0,
                    'is_completed'     => false,
                    'xp_claimed'       => false,
                    'completed_at'     => null,
                ];

                if (!empty($record['xp_claimed'])) {
                    continue;
                }

                $current = (int) ($record['current_progress'] ?? 0);
                if ($current >= $target) {
                    $readyToClaim[] = $mission->title;
                    continue;
                }

                $newProgress = min($target, $current + $increment);
                $record['current_progress'] = $newProgress;
                $guestMissions[$mission->id] = $record;
                $updatedCount++;

                if ($newProgress >= $target) {
                    $readyToClaim[] = $mission->title;
                }
            }

            $request->session()->put('guest_missions', $guestMissions);
        }

        return [
            'updated_count'  => $updatedCount,
            'ready_to_claim' => $readyToClaim,
        ];
    }
}
