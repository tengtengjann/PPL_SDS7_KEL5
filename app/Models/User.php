<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'nim',
        'email',
        'password',
        'role',
        'xp',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'xp' => 'integer',
        ];
    }

    public function isSreAdmin(): bool
    {
        return $this->role === 'sre' || $this->role === 'admin';
    }

    public function isStudent(): bool
    {
        return $this->role === 'mahasiswa';
    }

    public function progress(): HasMany
    {
        return $this->hasMany(Progress::class);
    }

    public function quizResults(): HasMany
    {
        return $this->hasMany(QuizResult::class);
    }

    /**
     * Riwayat pengerjaan Tantangan Skenario Energi oleh pengguna (F-11).
     */
    public function energyScenarioSubmissions(): HasMany
    {
        return $this->hasMany(EnergyScenarioSubmission::class);
    }

    /**
     * Studi kasus energi yang dibuat oleh pengguna Organisasi SRE (F-11).
     */
    public function createdEnergyScenarios(): HasMany
    {
        return $this->hasMany(EnergyScenario::class, 'created_by');
    }

    /**
     * Badge yang sudah diraih oleh user (relasi many-to-many via user_badges).
     */
    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class, 'user_badges')
                    ->withPivot('earned_at')
                    ->withTimestamps();
    }

    /**
     * Misi harian yang dilacak penyelesaiannya per pengguna (pivot mission_user).
     */
    public function missions(): BelongsToMany
    {
        return $this->belongsToMany(Mission::class, 'mission_user')
                    ->withPivot(['current_progress', 'is_completed', 'xp_claimed', 'completed_at'])
                    ->withTimestamps();
    }

    /**
     * Get user's current badge based on XP threshold.
     */
    public function getCurrentBadgeAttribute(): ?Achievement
    {
        return Achievement::where('xp_threshold', '<=', $this->xp ?? 0)
            ->orderBy('xp_threshold', 'desc')
            ->first();
    }
}
