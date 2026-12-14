<?php

declare(strict_types=1);

namespace App\Modules\Classes\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClassSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'class_type_id' => $this->class_type_id,
            'class_type' => $this->whenLoaded('classType', fn () => $this->classType ? [
                'id' => $this->classType->id,
                'name' => $this->classType->name,
                'color' => $this->classType->color,
            ] : null),
            'type' => $this->type?->value,
            'title' => $this->displayTitle(),
            'description' => $this->description,
            'color' => $this->displayColor(),
            'trainer_id' => $this->trainer_id,
            'trainer' => $this->whenLoaded('trainer', fn () => $this->trainer?->only(['id', 'first_name', 'last_name'])),
            'instructor' => $this->whenLoaded('trainer', fn () => $this->instructorFirstName()),
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'duration_minutes' => $this->when($this->starts_at && $this->ends_at, fn () => (int) $this->starts_at->diffInMinutes($this->ends_at)),
            'capacity' => $this->capacity,
            'booked_count' => $this->whenLoaded('bookings', fn () => $this->bookedCount()),
            'spots_left' => $this->whenLoaded('bookings', fn () => $this->spotsLeft()),
            'status' => $this->status->value,
            'room' => $this->room,
            'notes' => $this->notes,
            'bookings' => ClassBookingResource::collection($this->whenLoaded('bookings')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
