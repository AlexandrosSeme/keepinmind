<?php

declare(strict_types=1);

namespace App\Modules\Memberships\Models;

use App\Modules\Members\Models\Member;
use App\Modules\Memberships\Models\Enums\MembershipStatus;
use App\Modules\Payments\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Membership extends Model
{
    use HasFactory;

    protected $fillable = [
        'member_id',
        'plan_id',
        'status',
        'starts_at',
        'ends_at',
        'price_cents',
        'vat_rate',
        'frozen_at',
        'freeze_days_used',
        'cancelled_at',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date:Y-m-d',
            'ends_at' => 'date:Y-m-d',
            'frozen_at' => 'date:Y-m-d',
            'cancelled_at' => 'date:Y-m-d',
            'status' => MembershipStatus::class,
            'price_cents' => 'integer',
            'vat_rate' => 'float',
            'freeze_days_used' => 'integer',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'plan_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function scopeLive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            MembershipStatus::Pending->value,
            MembershipStatus::Active->value,
            MembershipStatus::Frozen->value,
        ])->whereDate('ends_at', '>=', now()->toDateString());
    }

    public function isExpired(): bool
    {
        return $this->ends_at->isPast() || $this->status === MembershipStatus::Expired;
    }
}
