<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Modules\Finance\Models\Enums\InvoiceStatus;
use App\Modules\Members\Models\Member;
use App\Modules\Memberships\Models\Membership;
use App\Modules\Payments\Models\Payment;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'number',
        'member_id',
        'status',
        'issue_date',
        'due_date',
        'last_contact',
        'subtotal_cents',
        'vat_cents',
        'total_cents',
        'paid_cents',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'issue_date' => 'date:Y-m-d',
            'due_date' => 'date:Y-m-d',
            'last_contact' => 'date:Y-m-d',
            'subtotal_cents' => 'integer',
            'vat_cents' => 'integer',
            'total_cents' => 'integer',
            'paid_cents' => 'integer',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function balanceCents(): int
    {
        return max(0, $this->total_cents - $this->paid_cents);
    }

    public function isSettled(): bool
    {
        return $this->paid_cents >= $this->total_cents;
    }
}
