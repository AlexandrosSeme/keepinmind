<?php

declare(strict_types=1);

namespace App\Modules\Portal\Resources;

use App\Modules\Attendance\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Visit
 */
class PortalVisitResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'checked_in_at' => $this->checked_in_at?->toIso8601String(),
            'checked_out_at' => $this->checked_out_at?->toIso8601String(),
            'method' => $this->method->value,
            'repeated' => ! $this->wasRecentlyCreated,
        ];
    }
}
