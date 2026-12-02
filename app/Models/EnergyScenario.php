<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EnergyScenario extends Model
{
    use HasFactory;

    public const CATEGORIES = Material::CATEGORIES;

    protected $fillable = [
        'title',
        'category',
        'description',
        'is_published',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function options(): HasMany
    {
        return $this->hasMany(EnergyScenarioOption::class, 'energy_scenario_id')
            ->orderBy('option_label');
    }

    public function correctOption(): HasOne
    {
        return $this->hasOne(EnergyScenarioOption::class, 'energy_scenario_id')
            ->where('is_correct', true);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(EnergyScenarioSubmission::class, 'energy_scenario_id');
    }
}
