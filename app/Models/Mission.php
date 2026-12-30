<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Mission extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'xp_reward',
        'criteria',
        'task_type',
        'task_category',
        'target_count',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'xp_reward'    => 'integer',
            'target_count' => 'integer',
            'is_active'    => 'boolean',
        ];
    }

    /**
     * Relasi many-to-many ke User melalui tabel pivot mission_user.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'mission_user')
            ->withPivot(['current_progress', 'is_completed', 'xp_claimed', 'completed_at'])
            ->withTimestamps();
    }

    /**
     * Scope hanya misi yang aktif.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Route tujuan tugas sesuai jenis misi (materi, kuis, tantangan skenario, game, atau fitur terkait).
     */
    public function getTaskRouteAttribute(): string
    {
        if ($this->task_type === 'material' && !empty($this->task_category)) {
            return route('materials.category', Str::slug($this->task_category));
        }

        return match ($this->task_type) {
            'quiz'        => route('quizzes.index'),
            'scenario'    => route('scenarios.index'),
            'game'        => route('games.index'),
            'leaderboard' => route('leaderboard.index'),
            'badge'       => route('badges.index'),
            'progress'    => route('learning-progress.index'),
            default       => route('materials.index'),
        };
    }

    /**
     * Akses kompatibilitas untuk properti $mission->xp (mis. di Beranda F-01).
     */
    public function getXpAttribute($value): int
    {
        return (int) ($this->attributes['xp_reward'] ?? $value ?? 0);
    }
}
