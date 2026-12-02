<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnergyScenarioSubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'energy_scenario_id',
        'selected_option_id',
        'is_correct',
    ];

    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(EnergyScenario::class, 'energy_scenario_id');
    }

    public function selectedOption(): BelongsTo
    {
        return $this->belongsTo(EnergyScenarioOption::class, 'selected_option_id');
    }
}
