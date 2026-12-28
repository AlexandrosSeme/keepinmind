<?php

declare(strict_types=1);

namespace App\Modules\Memberships\Resources;

use App\Modules\Members\Resources\MemberSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MembershipResource extends JsonResource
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
            'plan_id' => $this->plan_id,
            'plan' => $this->whenLoaded('plan', fn () => $this->plan === null ? null : [
                'id' => $this->plan->id,
                'name' => $this->plan->name,
                'category' => $this->plan->category?->value,
                'duration_days' => $this->plan->duration_days,
                'freeze_days_allowed' => $this->plan->freeze_days_allowed,
            ]),
            'status' => $this->status->value,
            'starts_at' => $this->starts_at?->toDateString(),
            'ends_at' => $this->ends_at?->toDateString(),
            'days_remaining' => $this->when(
                in_array($this->status->value, ['active', 'frozen', 'pending'], true),
                fn () => max(0, (int) today()->diffInDays($this->ends_at, false)),
            ),
            'price_cents' => $this->price_cents,
            'price' => $this->price_cents / 100,
            'vat_rate' => $this->vat_rate,
            'frozen_at' => $this->frozen_at?->toDateString(),
            'freeze_days_used' => $this->freeze_days_used,
            'cancelled_at' => $this->cancelled_at?->toDateString(),
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
