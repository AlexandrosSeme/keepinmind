<?php

declare(strict_types=1);

namespace App\Modules\Portal\Resources;

use App\Modules\Members\Models\Member;
use App\Modules\Memberships\Support\ExpiringSoon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Member
 */
class PortalMemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $membership = $this->currentMembership;

        return [
            'id' => $this->id,
            'code' => $this->code,
            'uuid' => $this->uuid,
            'name' => $this->first_name.' '.$this->last_name,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'email_enabled' => (bool) $this->email_enabled,
            'email_opted_out_at' => $this->email_opted_out_at?->toIso8601String(),
            'phone' => $this->phone,
            'account' => [
                'email' => $this->user?->email,
                'phone' => $this->user?->phone,
                'has_password' => $this->user?->password !== null,
                'has_pin' => (bool) $this->user?->hasPortalPin(),
                'email_verified' => $this->user?->email_verified_at !== null,
                'phone_verified' => $this->user?->phone_verified_at !== null,
            ],
            'status' => $this->status->value,
            'subscription_status' => $this->subscriptionStatus(),
            'awaiting_approval' => $this->awaitingPortalApproval(),
            'card_status' => $this->card_status?->value,
            'joined_at' => $this->joined_at?->toDateString(),
            'has_photo' => $this->photo_path !== null,
            'membership' => $this->when($membership !== null, fn () => [
                'status' => $membership->status->value,
                'plan' => $membership->plan?->name,
                'starts_at' => $membership->starts_at->toDateString(),
                'ends_at' => $membership->ends_at->toDateString(),
                'freeze_days_used' => $membership->freeze_days_used,
            ]),
            'visits_count' => $this->whenCounted('visits'),
        ];
    }

    private function subscriptionStatus(): ?string
    {
        $membership = $this->currentMembership;

        if ($membership === null || $membership->ends_at === null) {
            return null;
        }

        if ($membership->ends_at->toDateString() < today()->toDateString()) {
            return 'expired';
        }

        $daysLeft = (int) today()->diffInDays($membership->ends_at, false);

        return ExpiringSoon::matches($daysLeft) ? 'expiring_soon' : 'active';
    }
}
