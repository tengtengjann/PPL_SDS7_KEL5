<?php

namespace Database\Seeders;

use App\Models\Badge;
use App\Models\User;
use App\Services\BadgeAchievementService;
use Illuminate\Database\Seeder;

class BadgeSeeder extends Seeder
{
    /**
     * Seed data badge awal EnergiKita (F-09: PBI-025, PBI-026, PBI-027).
     * Idempotent menggunakan updateOrCreate berdasarkan nama agar ID & riwayat user_badges tetap aman.
     */
    public function run(): void
    {
        $badges = [
            // Kategori: Materi
            [
                'name'           => 'Penjelajah Pemula',
                'category'       => 'Materi',
                'description'    => 'Menyelesaikan 1 materi pembelajaran energi pertama. Langkah awal menuju pemahaman energi bersih.',
                'icon'           => 'leaf',
                'criteria_type'  => 'modules_completed',
                'criteria_value' => 1,
                'is_active'      => true,
            ],
            [
                'name'           => 'Penjelajah Aktif',
                'category'       => 'Materi',
                'description'    => 'Menyelesaikan 3 materi pembelajaran energi. Konsistensi belajar Anda mulai terlihat.',
                'icon'           => 'book',
                'criteria_type'  => 'modules_completed',
                'criteria_value' => 3,
                'is_active'      => true,
            ],
            [
                'name'           => 'Ahli Energi',
                'category'       => 'Materi',
                'description'    => 'Menyelesaikan 5 materi pembelajaran energi. Anda semakin mendalami ilmu energi terbarukan.',
                'icon'           => 'award',
                'criteria_type'  => 'modules_completed',
                'criteria_value' => 5,
                'is_active'      => true,
            ],
            [
                'name'           => 'Master Energi',
                'category'       => 'Materi',
                'description'    => 'Menyelesaikan 10 materi pembelajaran. Pengetahuan energi bersih Anda sudah sangat luas.',
                'icon'           => 'trophy',
                'criteria_type'  => 'modules_completed',
                'criteria_value' => 10,
                'is_active'      => true,
            ],

            // Kategori: Kuis
            [
                'name'           => 'Quiz Starter',
                'category'       => 'Kuis',
                'description'    => 'Lulus kuis pertama Anda dengan skor minimal 60.',
                'icon'           => 'check',
                'criteria_type'  => 'quizzes_passed',
                'criteria_value' => 1,
                'is_active'      => true,
            ],
            [
                'name'           => 'Skor Kuis Unggul',
                'category'       => 'Kuis',
                'description'    => 'Berhasil mendapatkan nilai kuis minimal 90 pada salah satu kuis energi.',
                'icon'           => 'star',
                'criteria_type'  => 'quiz_min_score',
                'criteria_value' => 90,
                'is_active'      => true,
            ],
            [
                'name'           => 'Quiz Champion',
                'category'       => 'Kuis',
                'description'    => 'Lulus 5 kuis energi berbeda dengan konsisten.',
                'icon'           => 'trophy',
                'criteria_type'  => 'quizzes_passed',
                'criteria_value' => 5,
                'is_active'      => true,
            ],
            [
                'name'           => 'Quiz Legend',
                'category'       => 'Kuis',
                'description'    => 'Lulus 10 kuis energi berbeda. Penguasaan materi Anda luar biasa.',
                'icon'           => 'shield',
                'criteria_type'  => 'quizzes_passed',
                'criteria_value' => 10,
                'is_active'      => true,
            ],

            // Kategori: Tantangan Energi
            [
                'name'           => 'Pemecah Masalah Energi',
                'category'       => 'Tantangan Energi',
                'description'    => 'Menyelesaikan 1 studi kasus tantangan skenario energi.',
                'icon'           => 'bolt',
                'criteria_type'  => 'scenarios_completed',
                'criteria_value' => 1,
                'is_active'      => true,
            ],
            [
                'name'           => 'Ahli Skenario Energi',
                'category'       => 'Tantangan Energi',
                'description'    => 'Menyelesaikan 10 studi kasus tantangan skenario energi berbeda.',
                'icon'           => 'shield',
                'criteria_type'  => 'scenarios_completed',
                'criteria_value' => 10,
                'is_active'      => true,
            ],

            // Kategori: Misi Harian
            [
                'name'           => 'Pejuang Misi Pertama',
                'category'       => 'Misi Harian',
                'description'    => 'Menyelesaikan 1 misi harian energi bersih dan mengklaim XP.',
                'icon'           => 'target',
                'criteria_type'  => 'missions_completed',
                'criteria_value' => 1,
                'is_active'      => true,
            ],

            // Kategori: XP & Level
            [
                'name'           => 'Green Explorer',
                'category'       => 'XP & Level',
                'description'    => 'Mengumpulkan total 50 XP dari aktivitas belajar energi bersih.',
                'icon'           => 'leaf',
                'criteria_type'  => 'xp_reached',
                'criteria_value' => 50,
                'is_active'      => true,
            ],
            [
                'name'           => 'Eco Warrior',
                'category'       => 'XP & Level',
                'description'    => 'Mengumpulkan total 150 XP sebagai pejuang transisi energi.',
                'icon'           => 'bolt',
                'criteria_type'  => 'xp_reached',
                'criteria_value' => 150,
                'is_active'      => true,
            ],
            [
                'name'           => 'Energy Guardian',
                'category'       => 'XP & Level',
                'description'    => 'Mengumpulkan total 500 XP sebagai penjaga energi bersih masa depan.',
                'icon'           => 'shield',
                'criteria_type'  => 'xp_reached',
                'criteria_value' => 500,
                'is_active'      => true,
            ],
        ];

        foreach ($badges as $badge) {
            Badge::updateOrCreate(
                ['name' => $badge['name']],
                $badge
            );
        }

        // Sinkronisasi badge otomatis ke user yang sudah ada (aman & anti duplikasi)
        $badgeService = app(BadgeAchievementService::class);
        foreach (User::all() as $user) {
            $badgeService->checkAndAwardBadge($user);
        }
    }
}
