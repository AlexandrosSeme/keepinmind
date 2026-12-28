<?php

declare(strict_types=1);

namespace App\Modules\Portal\Resources;

use App\Modules\Notifications\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Announcement
 */
class PortalAnnouncementResource extends JsonResource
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
            'kind' => $this->kind,
            'published_at' => $this->published_at?->toIso8601String(),
        ];
    }
}
