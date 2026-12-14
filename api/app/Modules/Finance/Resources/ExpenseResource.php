<?php

declare(strict_types=1);

namespace App\Modules\Finance\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExpenseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ]),
            'description' => $this->description,
            'amount_cents' => $this->amount_cents,
            'amount' => $this->amount_cents / 100,
            'vat_rate' => $this->vat_rate,
            'spent_at' => $this->spent_at?->toDateString(),
            'receipt_ref' => $this->receipt_ref,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
