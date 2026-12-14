<?php

declare(strict_types=1);

namespace App\Modules\Finance\Resources;

use App\Modules\Members\Resources\MemberSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'member_id' => $this->member_id,
            'member' => $this->whenLoaded('member', fn () => new MemberSummaryResource($this->member)),
            'status' => $this->status->value,
            'debt_status' => $this->debtStatus(),
            'days_overdue' => $this->daysOverdue(),
            'issue_date' => $this->issue_date?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'last_contact' => $this->last_contact?->toDateString(),
            'subtotal_cents' => $this->subtotal_cents,
            'vat_cents' => $this->vat_cents,
            'total_cents' => $this->total_cents,
            'paid_cents' => $this->paid_cents,
            'balance_cents' => $this->balanceCents(),
            'total' => $this->total_cents / 100,
            'paid' => $this->paid_cents / 100,
            'balance' => $this->balanceCents() / 100,
            'is_overdue' => $this->status->isOpen() && $this->due_date->isPast() && $this->balanceCents() > 0,
            'items' => InvoiceItemResource::collection($this->whenLoaded('items')),
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    private function daysOverdue(): int
    {
        if ($this->due_date === null || $this->balanceCents() <= 0 || ! $this->status->isOpen()) {
            return 0;
        }

        return max(0, (int) $this->due_date->diffInDays(today(), false));
    }

    /**
     * Legacy debt severity: overdue 1–9 days, warning 10–24, critical 25+.
     */
    private function debtStatus(): ?string
    {
        $days = $this->daysOverdue();

        return match (true) {
            $days <= 0 => null,
            $days < 10 => 'overdue',
            $days < 25 => 'warning',
            default => 'critical',
        };
    }
}
