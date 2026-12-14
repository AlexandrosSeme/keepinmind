<?php

declare(strict_types=1);

namespace App\Modules\Portal\Resources;

use App\Modules\Classes\Models\ClassBooking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ClassBooking
 */
class PortalBookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'booked_at' => $this->booked_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'session' => [
                'id' => $this->session->id,
                'title' => $this->session->displayTitle(),
                'type' => $this->session->classType?->name ?? $this->session->displayTitle(),
                'session_type' => $this->session->type?->value,
                'color' => $this->session->displayColor(),
                'description' => $this->session->description,
                'trainer' => $this->session->trainer ? trim($this->session->trainer->first_name.' '.$this->session->trainer->last_name) : null,
                'instructor' => $this->session->instructorFirstName(),
                'starts_at' => $this->session->starts_at->toIso8601String(),
                'ends_at' => $this->session->ends_at->toIso8601String(),
            ],
        ];
    }
}
