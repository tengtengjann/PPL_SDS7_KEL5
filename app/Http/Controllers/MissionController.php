<?php

namespace App\Http\Controllers;

use App\Models\Mission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MissionController extends Controller
{
    /**
     * PBI-019 & PBI-020:
     * Menampilkan daftar misi harian aktif beserta progres (current_progress / target_count),
     * status penyelesaian, dan total XP pengguna (mendukung mode login maupun guest/session).
     */
    public function index(Request $request)
    {
        $missions = Mission::active()->orderBy('id')->get();
        $user = Auth::user();
        $isGuest = !$user;

        if ($user) {
            $userMissions = DB::table('mission_user')
                ->where('user_id', $user->id)
                ->get()
                ->keyBy('mission_id');

            foreach ($missions as $mission) {
                $record = $userMissions->get($mission->id);
                $target = max(1, (int) ($mission->target_count ?? 1));
                $current = min($target, (int) ($record->current_progress ?? 0));

                $mission->target_count = $target;
                $mission->current_progress = $current;
                $mission->progress_percent = (int) round(($current / $target) * 100);
                $mission->is_eligible = $current >= $target;
                $mission->is_completed = (bool) ($record->is_completed ?? false);
                $mission->xp_claimed = (bool) ($record->xp_claimed ?? false);
                $mission->completed_at = $record->completed_at ?? null;
                $mission->status_label = ($mission->xp_claimed || $mission->is_completed)
                    ? 'Selesai'
                    : ($mission->is_eligible ? 'Syarat Terpenuhi' : ($current > 0 ? 'Sedang Berjalan' : 'Belum Dimulai'));
                $mission->task_url = $mission->task_route;
            }

            $totalXp = (int) ($user->xp ?? 0);
        } else {
            $guestMissions = $request->session()->get('guest_missions', []);

            foreach ($missions as $mission) {
                $record = $guestMissions[$mission->id] ?? null;
                $target = max(1, (int) ($mission->target_count ?? 1));
                $current = min($target, (int) ($record['current_progress'] ?? 0));

                $mission->target_count = $target;
                $mission->current_progress = $current;
                $mission->progress_percent = (int) round(($current / $target) * 100);
                $mission->is_eligible = $current >= $target;
                $mission->is_completed = (bool) ($record['is_completed'] ?? false);
                $mission->xp_claimed = (bool) ($record['xp_claimed'] ?? false);
                $mission->completed_at = $record['completed_at'] ?? null;
                $mission->status_label = ($mission->xp_claimed || $mission->is_completed)
                    ? 'Selesai'
                    : ($mission->is_eligible ? 'Syarat Terpenuhi' : ($current > 0 ? 'Sedang Berjalan' : 'Belum Dimulai'));
                $mission->task_url = $mission->task_route;
            }

            $totalXp = (int) $request->session()->get('guest_xp', 0);
        }

        $completedCount = $missions->where('is_completed', true)->count();
        $totalMissions = $missions->count();

        return view('missions.index', compact(
            'missions',
            'user',
            'isGuest',
            'totalXp',
            'completedCount',
            'totalMissions'
        ));
    }

    /**
     * Simulasi pemenuhan progres misi (+1) hingga mencapai target_count.
     * Tidak otomatis mengklaim XP; pengguna tetap harus menekan tombol Klaim XP
     * setelah current_progress >= target_count.
     */
    public function progress(Request $request, int $id): RedirectResponse
    {
        $mission = Mission::findOrFail($id);

        if (!$mission->is_active) {
            return redirect()->route('missions.index')
                ->with('error', "Misi \"{$mission->title}\" saat ini tidak aktif.");
        }

        $target = max(1, (int) ($mission->target_count ?? 1));
        $user = Auth::user();

        if ($user) {
            $newProgress = DB::transaction(function () use ($user, $mission, $target) {
                $existing = DB::table('mission_user')
                    ->where('user_id', $user->id)
                    ->where('mission_id', $mission->id)
                    ->lockForUpdate()
                    ->first();

                $now = now();
                $current = (int) ($existing->current_progress ?? 0);
                $updated = min($target, $current + 1);

                if ($existing) {
                    DB::table('mission_user')
                        ->where('id', $existing->id)
                        ->update([
                            'current_progress' => $updated,
                            'updated_at'       => $now,
                        ]);
                } else {
                    DB::table('mission_user')->insert([
                        'user_id'          => $user->id,
                        'mission_id'       => $mission->id,
                        'current_progress' => $updated,
                        'is_completed'     => false,
                        'xp_claimed'       => false,
                        'completed_at'     => null,
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ]);
                }

                return $updated;
            });
        } else {
            $guestMissions = $request->session()->get('guest_missions', []);
            $record = $guestMissions[$mission->id] ?? [
                'current_progress' => 0,
                'is_completed'     => false,
                'xp_claimed'       => false,
                'completed_at'     => null,
            ];

            $newProgress = min($target, (int) ($record['current_progress'] ?? 0) + 1);
            $record['current_progress'] = $newProgress;
            $guestMissions[$mission->id] = $record;

            $request->session()->put('guest_missions', $guestMissions);
        }

        if ($newProgress >= $target) {
            return redirect()->route('missions.index')
                ->with('success', "Progres misi \"{$mission->title}\" mencapai {$newProgress}/{$target}. Syarat terpenuhi, silakan klaim +{$mission->xp_reward} XP!");
        }

        return redirect()->route('missions.index')
            ->with('info', "Progres misi \"{$mission->title}\" bertambah menjadi {$newProgress}/{$target}.");
    }

    /**
     * Alias untuk complete() guna mendukung penamaan claim($id).
     */
    public function claim(Request $request, int $id): RedirectResponse
    {
        return $this->complete($request, $id);
    }

    /**
     * PBI-020 & PBI-021:
     * Validasi bahwa current_progress >= target_count sebelum menandai misi selesai,
     * menyimpan status ke mission_user (atau session guest), dan menambahkan xp_reward
     * ke total XP pengguna jika belum pernah diklaim (xp_claimed == false).
     */
    public function complete(Request $request, int $id): RedirectResponse
    {
        $mission = Mission::findOrFail($id);

        if (!$mission->is_active) {
            return redirect()->route('missions.index')
                ->with('error', "Misi \"{$mission->title}\" saat ini tidak aktif.");
        }

        $target = max(1, (int) ($mission->target_count ?? 1));
        $user = Auth::user();

        if ($user) {
            $outcome = DB::transaction(function () use ($user, $mission, $target) {
                $existing = DB::table('mission_user')
                    ->where('user_id', $user->id)
                    ->where('mission_id', $mission->id)
                    ->lockForUpdate()
                    ->first();

                if ($existing && $existing->xp_claimed) {
                    return 'already_claimed';
                }

                $currentProgress = (int) ($existing->current_progress ?? 0);
                if ($currentProgress < $target) {
                    return 'not_eligible';
                }

                $now = now();

                DB::table('mission_user')
                    ->where('id', $existing->id)
                    ->update([
                        'is_completed' => true,
                        'xp_claimed'   => true,
                        'completed_at' => $existing->completed_at ?? $now,
                        'updated_at'   => $now,
                    ]);

                $user->increment('xp', $mission->xp_reward);

                return 'claimed';
            });

            if ($outcome === 'already_claimed') {
                return redirect()->route('missions.index')
                    ->with('info', "Misi \"{$mission->title}\" sudah selesai dan XP sudah pernah diklaim.");
            }

            if ($outcome === 'not_eligible') {
                return redirect()->route('missions.index')
                    ->with('error', "Syarat misi belum terpenuhi! Selesaikan tugas hingga progres mencapai {$target}/{$target} terlebih dahulu.");
            }

            // Sinkronkan pencapaian badge otomatis jika memenuhi kriteria (F-09)
            $user->refresh();
            $badgeService = app(\App\Services\BadgeAchievementService::class);
            $newBadges = $badgeService->checkAndAwardBadge($user, ['xp_reached', 'missions_completed']);

            return redirect()->route('missions.index')
                ->with('success', "Selamat! Misi \"{$mission->title}\" selesai. Anda memperoleh +{$mission->xp_reward} XP!" . $badgeService->formatAwardMessage($newBadges));
        }

        // Mode Guest / Session untuk memudahkan pengujian tanpa login
        $guestMissions = $request->session()->get('guest_missions', []);
        $record = $guestMissions[$mission->id] ?? [
            'current_progress' => 0,
            'is_completed'     => false,
            'xp_claimed'       => false,
            'completed_at'     => null,
        ];

        if (!empty($record['xp_claimed'])) {
            return redirect()->route('missions.index')
                ->with('info', "Misi \"{$mission->title}\" sudah selesai dan XP sudah pernah diklaim.");
        }

        if ((int) ($record['current_progress'] ?? 0) < $target) {
            return redirect()->route('missions.index')
                ->with('error', "Syarat misi belum terpenuhi! Selesaikan tugas hingga progres mencapai {$target}/{$target} terlebih dahulu.");
        }

        $record['is_completed'] = true;
        $record['xp_claimed'] = true;
        $record['completed_at'] = now()->toDateTimeString();
        $guestMissions[$mission->id] = $record;

        $newGuestXp = (int) $request->session()->get('guest_xp', 0) + (int) $mission->xp_reward;

        $request->session()->put('guest_missions', $guestMissions);
        $request->session()->put('guest_xp', $newGuestXp);

        return redirect()->route('missions.index')
            ->with('success', "Selamat! Misi \"{$mission->title}\" selesai. Anda memperoleh +{$mission->xp_reward} XP!");
    }
}
