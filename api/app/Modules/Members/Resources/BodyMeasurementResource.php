<?php

declare(strict_types=1);

namespace App\Modules\Members\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Modules\Members\Models\BodyMeasurement
 */
class BodyMeasurementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'member_id' => $this->member_id,
            'measured_at' => $this->measured_at?->toDateString(),
            'weight_kg' => $this->weight_kg,
            'body_fat_pct' => $this->body_fat_pct,
            'muscle_mass_kg' => $this->muscle_mass_kg,
            'chest_cm' => $this->chest_cm,
            'waist_cm' => $this->waist_cm,
            'hips_cm' => $this->hips_cm,
            'arm_cm' => $this->arm_cm,
            'thigh_cm' => $this->thigh_cm,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
