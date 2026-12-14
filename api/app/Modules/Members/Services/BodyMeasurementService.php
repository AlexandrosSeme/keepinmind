<?php

declare(strict_types=1);

namespace App\Modules\Members\Services;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Modules\Members\Models\BodyMeasurement;
use App\Modules\Members\Models\Member;
use App\Modules\Members\Repositories\Contracts\BodyMeasurementRepositoryContract;
use Illuminate\Support\Collection;

/**
 * Body-measurement orchestration: staff record entries from the dashboard,
 * members self-log from the portal, and the trend history feeds the
 * progress charts on both surfaces.
 */
final class BodyMeasurementService
{
    /** Metric columns a measurement may carry. */
    private const METRICS = [
        'weight_kg', 'body_fat_pct', 'muscle_mass_kg',
        'chest_cm', 'waist_cm', 'hips_cm', 'arm_cm', 'thigh_cm',
    ];

    public function __construct(
        private readonly BodyMeasurementRepositoryContract $measurements,
    ) {}

    /**
     * @return Collection<int, BodyMeasurement>
     */
    public function listForMember(Member $member): Collection
    {
        return $this->measurements->forMember($member->id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function record(Member $member, array $data, ?int $createdBy): BodyMeasurement
    {
        $hasMetric = collect(self::METRICS)
            ->contains(fn (string $metric) => isset($data[$metric]) && $data[$metric] !== null && $data[$metric] !== '');

        if (! $hasMetric) {
            throw DomainRuleViolationException::because('Enter at least one measurement value (weight, body fat, muscle mass or a circumference).');
        }

        return $this->measurements->create([
            'member_id' => $member->id,
            'measured_at' => $data['measured_at'] ?? today()->toDateString(),
            'weight_kg' => $data['weight_kg'] ?? null,
            'body_fat_pct' => $data['body_fat_pct'] ?? null,
            'muscle_mass_kg' => $data['muscle_mass_kg'] ?? null,
            'chest_cm' => $data['chest_cm'] ?? null,
            'waist_cm' => $data['waist_cm'] ?? null,
            'hips_cm' => $data['hips_cm'] ?? null,
            'arm_cm' => $data['arm_cm'] ?? null,
            'thigh_cm' => $data['thigh_cm'] ?? null,
            'notes' => $data['notes'] ?? null,
            'created_by' => $createdBy,
        ]);
    }

    public function delete(BodyMeasurement $measurement): void
    {
        $this->measurements->delete($measurement);
    }
}
