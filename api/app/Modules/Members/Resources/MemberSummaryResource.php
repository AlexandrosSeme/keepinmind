<?php

declare(strict_types=1);

namespace App\Modules\Members\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Compact member representation embedded in other resources.
 */
class MemberSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->first_name.' '.$this->last_name,
            'phone' => $this->phone,
            'email' => $this->email,
        ];
    }
}
