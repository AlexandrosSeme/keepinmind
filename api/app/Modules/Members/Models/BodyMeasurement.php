<?php

declare(strict_types=1);

namespace App\Modules\Members\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One body-measurement entry (μετρήσεις σώματος) for a member: weight,
 * body fat, muscle mass and circumferences, taken on a given date. Staff
 * record them from the dashboard; members can also self-log from the
 * portal. Entries with only some metrics filled are allowed — the trend
 * charts simply skip missing values.
 */
class BodyMeasurement extends Model
{
    protected $fillable = [
        'member_id',
        'measured_at',
        'weight_kg',
        'body_fat_pct',
        'muscle_mass_kg',
        'chest_cm',
        'waist_cm',
        'hips_cm',
        'arm_cm',
        'thigh_cm',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'measured_at' => 'date:Y-m-d',
            'weight_kg' => 'float',
            'body_fat_pct' => 'float',
            'muscle_mass_kg' => 'float',
            'chest_cm' => 'float',
            'waist_cm' => 'float',
            'hips_cm' => 'float',
            'arm_cm' => 'float',
            'thigh_cm' => 'float',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
