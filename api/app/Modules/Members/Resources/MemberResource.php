<?php

declare(strict_types=1);

namespace App\Modules\Members\Resources;

use App\Modules\Memberships\Resources\MembershipResource;
use App\Modules\Memberships\Support\ExpiringSoon;
use App\Modules\Portal\Models\PortalDevice;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;

class MemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'code' => $this->code,
            'uuid' => $this->uuid,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'name' => $this->first_name.' '.$this->last_name,
            'email' => $this->email,
            'email_enabled' => (bool) $this->email_enabled,
            'email_opted_out_at' => $this->email_opted_out_at?->toIso8601String(),
            'phone' => $this->phone,
            'home_phone' => $this->home_phone,
            'birth_date' => $this->birth_date?->toDateString(),
            'gender' => $this->gender,
            'address' => $this->address,
            'notes' => $this->notes,
            'onboarding' => $this->onboarding,
            'status' => $this->status->value,
            'subscription_status' => $this->subscriptionStatus(),
            'card_number' => $this->card_number,
            'card_status' => $this->card_status?->value,
            'joined_at' => $this->joined_at?->toDateString(),
            'visits_count_30d' => $this->visitsCount30d(),
            'has_photo' => $this->photo_path !== null,
            'has_portal_pin' => (bool) $this->user?->hasPortalPin(),
            'photo_url' => $this->photo_path !== null
                ? url('/api/v1/members/'.$this->id.'/photo')
                : null,
            'medical_document_pages' => is_array($this->medical_document) ? count($this->medical_document) : 0,
            'current_membership' => $this->whenLoaded(
                'currentMembership',
                fn () => new MembershipResource($this->currentMembership),
            ),
            'portal_devices' => $this->whenLoaded('portalDevices', function (): array {
                $hasApproved = fn ($device): bool => $this->portalDevices->contains(
                    fn ($other): bool => $other->status === 'approved' && (int) $other->id !== (int) $device->id,
                );

                return $this->portalDevices
                    ->map(fn ($device): array => [
                        'id' => $device->id,
                        'platform' => $device->platform,
                        'browser' => $device->browser,
                        'model' => $device->model,
                        'label' => $device->displayLabel(),
                        'status' => $device->status,
                        'kind' => $hasApproved($device) ? 'extra' : 'first',
                        'device_uuid' => $device->device_uuid,
                        'short_id' => $device->shortId(),
                        'used_by_others' => $device->isSharedWithOtherMember(),
                        'other_members' => $this->otherMemberNames($device),
                        'last_used_at' => $device->last_used_at?->toIso8601String(),
                    ])
                    ->values()
                    ->all();
            }),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    private function visitsCount30d(): int
    {
        return (int) DB::table('visits')
            ->where('member_id', $this->id)
            ->where('checked_in_at', '>=', CarbonImmutable::now()->subDays(30))
            ->count();
    }

    /**
     * Names of other memberships that signed in from this device.
     * Soft-deleted members still count: their device row remains, and
     * hiding the name used to crash the whole members list.
     *
     * @return list<string>
     */
    private function otherMemberNames(PortalDevice $device): array
    {
        if (! $device->isSharedWithOtherMember()) {
            return [];
        }

        return PortalDevice::query()
            ->where('device_uuid', $device->device_uuid)
            ->where('member_id', '!=', $this->id)
            ->with(['member' => fn ($query) => $query->withTrashed()])
            ->get()
            ->map(function (PortalDevice $other): ?string {
                if ($other->member === null) {
                    return null;
                }

                $name = trim($other->member->first_name.' '.$other->member->last_name);

                return $name !== '' ? $name : null;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Subscription status derived from the current membership end date
     * and the gym's expiring-soon window.
     */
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
