<?php

declare(strict_types=1);

namespace App\Modules\Members\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Measurement payload. Like StorePhotoRequest, authorization lives on the
 * routes (staff: members.update; portal: self-service) so both surfaces
 * share these rules.
 */
class StoreMeasurementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $metric = ['nullable', 'numeric', 'min:0', 'max:999'];
        $today = now()->toDateString();
        $twoYearsAgo = now()->subYears(2)->toDateString();

        return [
            'measured_at' => ['nullable', 'date', 'after_or_equal:'.$twoYearsAgo, 'before_or_equal:'.$today],
            'weight_kg' => $metric,
            'body_fat_pct' => ['nullable', 'numeric', 'min:0', 'max:80'],
            'muscle_mass_kg' => $metric,
            'chest_cm' => $metric,
            'waist_cm' => $metric,
            'hips_cm' => $metric,
            'arm_cm' => $metric,
            'thigh_cm' => $metric,
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
