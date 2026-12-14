<?php

declare(strict_types=1);

namespace App\Modules\Portal\Models;

use App\Modules\Members\Models\Member;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A browser/installation signed into the member portal. The device UUID is
 * generated client-side and sent with every login, so the gym can see which
 * devices a membership is used from — and whether one device is shared by
 * two different memberships.
 */
class PortalDevice extends Model
{
    protected $fillable = [
        'member_id',
        'device_uuid',
        'platform',
        'browser',
        'user_agent',
        'token_id',
        'last_used_at',
    ];

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * True when another membership has also signed in from this device.
     */
    public function isSharedWithOtherMember(): bool
    {
        return self::query()
            ->where('device_uuid', $this->device_uuid)
            ->where('member_id', '!=', $this->member_id)
            ->exists();
    }
}
