<?php

declare(strict_types=1);

namespace App\Modules\Portal\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Members\Models\Member;
use App\Modules\Portal\Services\PortalDeviceIdentity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A browser/installation signed into the member portal. The device UUID is
 * generated client-side and sent with every login, so the gym can see which
 * devices a membership is used from — and whether one device is shared by
 * two different memberships. The first phone is trusted immediately. A
 * later phone stays pending until reception approves it.
 */
class PortalDevice extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'member_id',
        'device_uuid',
        'platform',
        'browser',
        'model',
        'label',
        'status',
        'user_agent',
        'token_id',
        'last_used_at',
        'approved_at',
        'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function displayLabel(): string
    {
        if (filled($this->label)) {
            return (string) $this->label;
        }

        return PortalDeviceIdentity::label($this->model, $this->platform, $this->browser);
    }

    public function shortId(): string
    {
        $uuid = (string) $this->device_uuid;

        return strlen($uuid) <= 8 ? $uuid : substr($uuid, -8);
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
