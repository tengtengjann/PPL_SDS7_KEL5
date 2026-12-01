<?php

namespace Database\Seeders;

use App\Models\Mission;
use Illuminate\Database\Seeder;

class MissionSeeder extends Seeder
{
    /**
     * Seed data misi harian bertema SDG 7 (Energi Bersih dan Terjangkau).
     */
    public function run(): void
    {
        $missions = [
            [
                'title'        => 'Pelajari Modul Dasar PLTS Fotovoltaik',
                'description'  => 'Pahami cara kerja sel surya dalam mengubah radiasi matahari menjadi energi listrik bersih sesuai target SDG 7.2.',
                'xp_reward'    => 25,
                'criteria'     => 'Baca dan selesaikan minimal 1 materi kategori Energi Surya.',
                'task_type'    => 'material',
                'target_count' => 1,
                'is_active'    => true,
            ],
            [
                'title'        => 'Uji Pemahaman: Kuis Cepat Energi Angin',
                'description'  => 'Eksplorasi potensi Pembangkit Listrik Tenaga Bayu (PLTB) di Indonesia melalui tantangan kuis interaktif.',
                'xp_reward'    => 30,
                'criteria'     => 'Jawab minimal 3 pertanyaan kuis turbin angin dengan benar.',
                'task_type'    => 'quiz',
                'target_count' => 3,
                'is_active'    => true,
            ],
            [
                'title'        => 'Eksplorasi Pembangkit Mikrohidro Pedesaan',
                'description'  => 'Pelajari pemanfaatan aliran sungai kecil (PLTMH) untuk menghadirkan akses listrik bersih dan terjangkau di wilayah terpencil.',
                'xp_reward'    => 25,
                'criteria'     => 'Baca modul studi kasus Energi Air hingga selesai.',
                'task_type'    => 'material',
                'target_count' => 1,
                'is_active'    => true,
            ],
            [
                'title'        => 'Terapkan 3 Aksi Hemat Energi Hari Ini',
                'description'  => 'Kurangi pemborosan listrik harian dengan mematikan lampu yang tidak digunakan, mencabut charger standby, dan mengatur suhu AC.',
                'xp_reward'    => 20,
                'criteria'     => 'Jalankan dan catat 3 aksi konservasi energi rumah tangga.',
                'task_type'    => 'material',
                'target_count' => 3,
                'is_active'    => true,
            ],
            [
                'title'        => 'Duta Transisi Energi Bersih SDG 7',
                'description'  => 'Perkuat komitmen generasi muda menuju target Net-Zero Emission 2030 dengan menyelesaikan dua topik energi terbarukan berbeda.',
                'xp_reward'    => 40,
                'criteria'     => 'Pelajari 2 modul dari kategori energi yang berbeda hari ini.',
                'task_type'    => 'material',
                'target_count' => 2,
                'is_active'    => true,
            ],
        ];

        foreach ($missions as $mission) {
            Mission::updateOrCreate(
                ['title' => $mission['title']],
                $mission
            );
        }
    }
}
