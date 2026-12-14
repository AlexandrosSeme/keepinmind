<?php

declare(strict_types=1);

namespace App\Modules\Classes\Resources;

use App\Modules\Members\Resources\MemberSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClassBookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'class_session_id' => $this->class_session_id,
            'member_id' => $this->member_id,
            'member' => $this->whenLoaded('member', fn () => new MemberSummaryResource($this->member)),
            'status' => $this->status->value,
            'notes' => $this->notes,
            'booked_at' => $this->booked_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'session' => $this->whenLoaded('session', fn () => new ClassSessionResource($this->session)),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
