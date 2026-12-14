<?php

declare(strict_types=1);

namespace App\Modules\Payments\Models;

use App\Modules\Finance\Models\Invoice;
use App\Modules\Members\Models\Member;
use App\Modules\Memberships\Models\Membership;
use App\Modules\Payments\Models\Enums\PaymentMethod;
use App\Modules\Payments\Models\Enums\PaymentStatus;
use App\Modules\Payments\Models\Enums\PaymentType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'member_id',
        'membership_id',
        'invoice_id',
        'type',
        'status',
        'amount_cents',
        'method',
        'paid_at',
        'reference',
        'notes',
        'refund_of',
        'received_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => PaymentType::class,
            'status' => PaymentStatus::class,
            'method' => PaymentMethod::class,
            'amount_cents' => 'integer',
            'paid_at' => 'datetime',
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

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function original(): BelongsTo
    {
        return $this->belongsTo(self::class, 'refund_of');
    }
}
