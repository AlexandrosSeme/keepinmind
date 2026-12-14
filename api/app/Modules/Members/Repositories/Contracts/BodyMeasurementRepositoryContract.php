<?php

declare(strict_types=1);

namespace App\Modules\Members\Repositories\Contracts;

use App\Modules\Members\Models\BodyMeasurement;
use Illuminate\Support\Collection;

interface BodyMeasurementRepositoryContract
{
    /**
     * All measurements of a member, oldest first (chart-friendly order).
     *
     * @return Collection<int, BodyMeasurement>
     */
    public function forMember(int $memberId): Collection;

    public function create(array $attributes): BodyMeasurement;

    public function delete(BodyMeasurement $measurement): void;
}
