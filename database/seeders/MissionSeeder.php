<?php

namespace Database\Seeders;

use App\Models\Mission;
use Illuminate\Database\Seeder;

class MissionSeeder extends Seeder
{
    /**
     * Seed 3 misi aktif yang sesuai dengan fitur yang benar-benar tersedia di website.
     */
    public function run(): void
    {
        $missions = [
            [
                'title'         => 'Pelajari Modul Dasar PLTS Fotovoltaik',
                'description'   => 'Pahami cara kerja sel surya dalam mengubah radiasi matahari menjadi energi listrik bersih sesuai target SDG 7.2.',
                'xp_reward'     => 25,
                'criteria'      => 'Mahasiswa menyelesaikan materi Energi Surya.',
                'task_type'     => 'material',
                'task_category' => 'Energi Surya',
                'target_count'  => 1,
                'is_active'     => true,
            ],
            [
                'title'         => 'Uji Pemahaman Energi Angin',
                'description'   => 'Uji pemahaman energi terbarukan Anda melalui pengerjaan kuis interaktif.',
                'xp_reward'     => 30,
                'criteria'      => 'Mahasiswa menjawab minimal 3 pertanyaan kuis dengan benar.',
                'task_type'     => 'quiz',
                'task_category' => null,
                'target_count'  => 3,
                'is_active'     => true,
            ],
            [
                'title'         => 'Tantangan Skenario Energi',
                'description'   => 'Analisis studi kasus permasalahan energi nyata dan pilih solusi paling tepat.',
                'xp_reward'     => 20,
                'criteria'      => 'Mahasiswa berhasil menyelesaikan minimal 1 studi kasus pada fitur Tantangan Energi.',
                'task_type'     => 'scenario',
                'task_category' => null,
                'target_count'  => 1,
                'is_active'     => true,
            ],
        ];

        $activeTitles = [];
        foreach ($missions as $mission) {
            $activeTitles[] = $mission['title'];

            // Migrasi judul lama misi ke-2 agar riwayat ID tetap terjaga bila ada
            if ($mission['title'] === 'Uji Pemahaman Energi Angin') {
                $oldQuizMission = Mission::where('title', 'Uji Pemahaman: Kuis Cepat Energi Angin')->first();
                if ($oldQuizMission && !Mission::where('title', $mission['title'])->exists()) {
                    $oldQuizMission->update($mission);
                    continue;
                }
            }

            // Migrasi misi lama ke-3 (checklist) menjadi Tantangan Skenario Energi agar ID rapi
            if ($mission['title'] === 'Tantangan Skenario Energi') {
                $oldChecklistMission = Mission::where('title', 'Terapkan 3 Aksi Hemat Energi Hari Ini')->first();
                if ($oldChecklistMission && !Mission::where('title', $mission['title'])->exists()) {
                    $oldChecklistMission->update($mission);
                    continue;
                }
            }

            Mission::updateOrCreate(
                ['title' => $mission['title']],
                $mission
            );
        }

        // Nonaktifkan misi lama lain yang tidak sesuai daftar terbaru (tanpa menghapus data)
        Mission::whereNotIn('title', $activeTitles)->update(['is_active' => false]);
    }
}
