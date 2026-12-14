<?php

declare(strict_types=1);

namespace App\Modules\Identity\Resources;

use App\Modules\Identity\DTOs\AuthTokenResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AuthTokenResult
 */
class AuthTokenResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'token' => $this->token,
            'token_type' => 'Bearer',
            'expires_at' => $this->expiresAt,
            'user' => new UserResource($this->user),
        ];
    }
}
