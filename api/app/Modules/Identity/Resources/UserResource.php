<?php

declare(strict_types=1);

namespace App\Modules\Identity\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'is_active' => $this->is_active,
            'last_sign_in_at' => $this->last_sign_in_at?->toIso8601String(),
            'role' => $this->whenLoaded('role', fn () => new RoleResource($this->role)),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
