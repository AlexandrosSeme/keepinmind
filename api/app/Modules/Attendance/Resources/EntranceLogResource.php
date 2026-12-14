<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Resources;

use App\Modules\Members\Resources\MemberSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EntranceLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'member_id' => $this->member_id,
            'member_name' => $this->member_name,
            'member_phone' => $this->member_phone,
            'member_status' => $this->member_status,
            'validation_status' => $this->validation_status?->value,
            'validation_message' => $this->validation_message,
            'entrance_type' => $this->entrance_type?->value,
            'notes' => $this->notes,
            'timestamp' => $this->created_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'member' => $this->whenLoaded('member', fn () => new MemberSummaryResource($this->member)),
            'membership_id' => $this->membership_id,
        ];
    }
}
