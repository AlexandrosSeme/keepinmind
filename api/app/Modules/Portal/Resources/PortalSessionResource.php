<?php

declare(strict_types=1);

namespace App\Modules\Portal\Resources;

use App\Modules\Classes\Models\ClassSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A bookable class session as shown in the portal schedule.
 *
 * @mixin ClassSession
 */
class PortalSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $bookedByMe = $this->resource->relationLoaded('bookings')
            && $request->user() !== null
            && $this->bookings->contains(
                fn ($booking) => $booking->member_id === $request->user()->id && $booking->status->value === 'booked',
            );

        return [
            'id' => $this->id,
            'title' => $this->displayTitle(),
            'type' => $this->classType?->name ?? $this->displayTitle(),
            'session_type' => $this->type?->value,
            'description' => $this->description,
            'color' => $this->displayColor(),
            'trainer' => $this->trainer ? trim($this->trainer->first_name.' '.$this->trainer->last_name) : null,
            'instructor' => $this->instructorFirstName(),
            'room' => $this->room,
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
            'capacity' => $this->capacity,
            'current_participants' => $this->bookedCount(),
            'spots_left' => $this->spotsLeft(),
            'status' => $this->status->value,
            'booked_by_me' => $bookedByMe,
            'on_waitlist' => (bool) ($this->resource->on_waitlist ?? false),
        ];
    }
}
