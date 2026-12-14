<?php

declare(strict_types=1);

namespace App\Modules\Payments\Resources;

use App\Modules\Members\Resources\MemberSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'member_id' => $this->member_id,
            'member' => $this->whenLoaded('member', fn () => new MemberSummaryResource($this->member)),
            'membership_id' => $this->membership_id,
            'membership' => $this->whenLoaded('membership', fn () => [
                'id' => $this->membership->id,
                'plan' => $this->membership->plan?->name,
                'ends_at' => $this->membership->ends_at?->toDateString(),
            ]),
            'invoice_id' => $this->invoice_id,
            'invoice_number' => $this->whenLoaded('invoice', fn () => $this->invoice?->number),
            'type' => $this->type->value,
            'status' => $this->status?->value,
            'amount_cents' => $this->amount_cents,
            'amount' => $this->amount_cents / 100,
            'method' => $this->method->value,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'reference' => $this->reference,
            'notes' => $this->notes,
            'refund_of' => $this->refund_of,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
