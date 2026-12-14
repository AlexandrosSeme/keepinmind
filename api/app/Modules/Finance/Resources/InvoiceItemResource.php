<?php

declare(strict_types=1);

namespace App\Modules\Finance\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'description' => $this->description,
            'quantity' => $this->quantity,
            'unit_price_cents' => $this->unit_price_cents,
            'vat_rate' => $this->vat_rate,
            'total_cents' => $this->total_cents,
            'total' => $this->total_cents / 100,
            'membership_id' => $this->membership_id,
        ];
    }
}
