<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Resources;

use App\Modules\Notifications\Support\AnnouncementAudience;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnnouncementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'body' => $this->body,
            'audience' => $this->audience,
            'kind' => $this->kind,
            'audiences' => AnnouncementAudience::normalize($this->audiences, $this->audience),
            'recipient_count' => $this->recipient_count,
            'published' => (bool) $this->is_active,
            'published_at' => $this->published_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'created_by' => $this->created_by,
            'author' => $this->whenLoaded('author', fn () => $this->author?->name),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
