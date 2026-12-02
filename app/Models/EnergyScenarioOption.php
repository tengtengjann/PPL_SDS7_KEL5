<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EnergyScenarioOption extends Model
{
    use HasFactory;

    protected $fillable = [
        'energy_scenario_id',
        'option_label',
        'option_text',
        'is_correct',
        'explanation',
    ];

    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
        ];
    }

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(EnergyScenario::class, 'energy_scenario_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(EnergyScenarioSubmission::class, 'selected_option_id');
    }
}
