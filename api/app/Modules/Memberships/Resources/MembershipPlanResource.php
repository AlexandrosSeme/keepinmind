<?php

declare(strict_types=1);

namespace App\Modules\Memberships\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MembershipPlanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'category' => $this->category?->value,
            'description' => $this->description,
            'duration_days' => $this->duration_days,
            'duration' => sprintf('%d ημέρες', $this->duration_days),
            'price_cents' => $this->price_cents,
            'price' => $this->price_cents / 100,
            'vat_rate' => $this->vat_rate,
            'freeze_days_allowed' => $this->freeze_days_allowed,
            'visits_included' => $this->visits_included,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
        ];
    }
}
