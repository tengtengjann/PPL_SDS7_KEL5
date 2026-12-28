<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Badge extends Model
{
    use HasFactory;

    /**
     * Daftar kategori badge yang didukung.
     *
     * @var list<string>
     */
    public const CATEGORIES = [
        'Materi',
        'Kuis',
        'Tantangan Energi',
        'Misi Harian',
        'XP & Level',
        'Umum',
    ];

    /**
     * Daftar jenis persyaratan fleksibel yang didukung sistem otomatis.
     *
     * @var array<string, array{label: string, unit: string, hint: string, max: int|null}>
     */
    public const CRITERIA_TYPES = [
        'modules_completed' => [
            'label' => 'Materi Diselesaikan',
            'unit'  => 'materi',
            'hint'  => 'Jumlah modul materi berstatus selesai (contoh: 1, 5, 10).',
            'max'   => null,
        ],
        'quizzes_passed' => [
            'label' => 'Kuis Lulus (Skor >= 60)',
            'unit'  => 'kuis',
            'hint'  => 'Jumlah kuis berbeda yang lulus dengan skor minimal 60 (contoh: 1, 5).',
            'max'   => null,
        ],
        'quiz_min_score' => [
            'label' => 'Nilai Kuis Minimal',
            'unit'  => 'poin',
            'hint'  => 'Skor tertinggi kuis minimal yang harus diraih, rentang 1–100 (contoh: 90).',
            'max'   => 100,
        ],
        'scenarios_completed' => [
            'label' => 'Tantangan Energi Diselesaikan',
            'unit'  => 'tantangan',
            'hint'  => 'Jumlah studi kasus tantangan energi berbeda yang dikerjakan (contoh: 1, 10).',
            'max'   => null,
        ],
        'scenarios_correct' => [
            'label' => 'Tantangan Energi Benar',
            'unit'  => 'tantangan benar',
            'hint'  => 'Jumlah studi kasus tantangan energi berbeda yang dijawab benar (contoh: 1, 5).',
            'max'   => null,
        ],
        'missions_completed' => [
            'label' => 'Misi Harian Diselesaikan',
            'unit'  => 'misi',
            'hint'  => 'Jumlah misi harian yang sudah selesai dan diklaim XP-nya (contoh: 1, 5).',
            'max'   => null,
        ],
        'xp_reached' => [
            'label' => 'Total XP Dicapai',
            'unit'  => 'XP',
            'hint'  => 'Total akumulasi XP yang dimiliki mahasiswa (contoh: 50, 150, 500).',
            'max'   => null,
        ],
    ];

    /**
     * Pilihan ikon SVG standar yang selaras dengan desain aplikasi.
     *
     * @var array<string, string>
     */
    public const ICON_OPTIONS = [
        'award'   => 'Medali',
        'leaf'    => 'Daun Hijau',
        'book'    => 'Buku Materi',
        'trophy'  => 'Piala',
        'bolt'    => 'Energi / Petir',
        'shield'  => 'Perisai',
        'sun'     => 'Energi Surya',
        'wind'    => 'Energi Angin',
        'droplet' => 'Energi Air',
        'target'  => 'Target Misi',
        'star'    => 'Bintang',
        'check'   => 'Centang',
    ];

    protected $fillable = [
        'name',
        'category',
        'description',
        'icon',
        'criteria_type',
        'criteria_value',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'criteria_value' => 'integer',
            'is_active'      => 'boolean',
        ];
    }

    /**
     * Scope hanya badge yang aktif ditampilkan/diberikan.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * User yang telah meraih badge ini.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_badges')
                    ->withPivot('earned_at')
                    ->withTimestamps();
    }

    /**
     * Catatan pivot user_badges untuk badge ini.
     */
    public function userBadges(): HasMany
    {
        return $this->hasMany(UserBadge::class);
    }

    /**
     * Label jenis kriteria yang ramah dibaca.
     */
    public function getCriteriaTypeLabelAttribute(): string
    {
        return self::CRITERIA_TYPES[$this->criteria_type]['label']
            ?? ucwords(str_replace('_', ' ', $this->criteria_type));
    }

    /**
     * Label persyaratan lengkap untuk ditampilkan kepada mahasiswa & SRE.
     */
    public function getCriteriaLabelAttribute(): string
    {
        return match ($this->criteria_type) {
            'modules_completed'   => "Selesaikan {$this->criteria_value} materi pembelajaran",
            'quizzes_passed'      => "Lulus {$this->criteria_value} kuis (skor minimal 60)",
            'quiz_min_score'      => "Raih nilai kuis minimal {$this->criteria_value}",
            'scenarios_completed' => "Selesaikan {$this->criteria_value} tantangan energi",
            'scenarios_correct'   => "Jawab benar {$this->criteria_value} tantangan energi",
            'missions_completed'  => "Selesaikan {$this->criteria_value} misi harian",
            'xp_reached'          => "Kumpulkan total {$this->criteria_value} XP",
            default               => "{$this->criteria_type_label}: {$this->criteria_value}",
        };
    }

    /**
     * Hitung progres pencapaian badge berdasarkan statistik aktivitas mahasiswa.
     *
     * @param  array<string, int>  $stats
     * @return array{current: int, target: int, percent: int, is_met: bool, unit: string}
     */
    public function progressFromStats(array $stats): array
    {
        $target = max(1, (int) $this->criteria_value);
        $current = max(0, (int) ($stats[$this->criteria_type] ?? 0));
        $percent = min(100, (int) round(($current / $target) * 100));
        $unit = self::CRITERIA_TYPES[$this->criteria_type]['unit'] ?? '';

        return [
            'current' => $current,
            'target'  => $target,
            'percent' => $percent,
            'is_met'  => $current >= $target,
            'unit'    => $unit,
        ];
    }
}
