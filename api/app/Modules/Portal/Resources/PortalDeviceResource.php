<?php

declare(strict_types=1);

namespace App\Modules\Portal\Resources;

use App\Modules\Portal\Models\PortalDevice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PortalDevice
 */
class PortalDeviceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'device_uuid' => $this->device_uuid,
            'platform' => $this->platform,
            'browser' => $this->browser,
            'model' => $this->model,
            'label' => $this->displayLabel(),
            'status' => $this->status,
            'short_id' => $this->shortId(),
            'is_current' => $this->when(isset($this->is_current), (bool) ($this->is_current ?? false)),
            'used_by_others' => $this->when(isset($this->used_by_others), (bool) ($this->used_by_others ?? false)),
            'last_used_at' => $this->last_used_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
