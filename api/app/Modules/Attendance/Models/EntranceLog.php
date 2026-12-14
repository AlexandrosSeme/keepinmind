<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Models;

use App\Modules\Attendance\Models\Enums\EntranceType;
use App\Modules\Attendance\Models\Enums\EntranceValidationStatus;
use App\Modules\Members\Models\Member;
use App\Modules\Memberships\Models\Membership;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Insert-only audit trail of every check-in attempt. Unlike `visits` (which
 * only records admitted members), this table also keeps rejected attempts:
 * expired memberships, cancelled cards and unknown codes.
 */
class EntranceLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'member_id',
        'membership_id',
        'member_name',
        'member_phone',
        'member_status',
        'validation_status',
        'validation_message',
        'entrance_type',
        'notes',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'validation_status' => EntranceValidationStatus::class,
            'entrance_type' => EntranceType::class,
            'created_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }
}
