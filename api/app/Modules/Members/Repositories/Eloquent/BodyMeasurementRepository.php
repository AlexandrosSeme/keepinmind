<?php

declare(strict_types=1);

namespace App\Modules\Members\Repositories\Eloquent;

use App\Modules\Members\Models\BodyMeasurement;
use App\Modules\Members\Repositories\Contracts\BodyMeasurementRepositoryContract;
use Illuminate\Support\Collection;

class BodyMeasurementRepository implements BodyMeasurementRepositoryContract
{
    public function forMember(int $memberId): Collection
    {
        return BodyMeasurement::query()
            ->where('member_id', $memberId)
            ->orderBy('measured_at')
            ->orderBy('id')
            ->get();
    }

    public function create(array $attributes): BodyMeasurement
    {
        return BodyMeasurement::query()->create($attributes);
    }

    public function delete(BodyMeasurement $measurement): void
    {
        $measurement->delete();
    }
}
