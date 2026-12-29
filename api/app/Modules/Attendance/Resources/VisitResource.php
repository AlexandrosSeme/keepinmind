<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Resources;

use App\Modules\Members\Resources\MemberSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VisitResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'member_id' => $this->member_id,
            'member' => $this->whenLoaded('member', fn () => new MemberSummaryResource($this->member)),
            'membership_id' => $this->membership_id,
            'method' => $this->method->value,
            'checked_in_at' => $this->checked_in_at?->toIso8601String(),
            'checked_out_at' => $this->checked_out_at?->toIso8601String(),
            'duration_minutes' => $this->when(
                $this->checked_out_at !== null,
                fn () => (int) $this->checked_in_at->diffInMinutes($this->checked_out_at),
            ),
            'is_open' => $this->isOpen(),
            // True when this scan was ignored because the member is still inside.
            'repeated' => ! $this->wasRecentlyCreated,
        ];
    }
}
