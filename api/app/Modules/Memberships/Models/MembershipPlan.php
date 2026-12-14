<?php

declare(strict_types=1);

namespace App\Modules\Memberships\Models;

use App\Modules\Memberships\Models\Enums\MembershipPlanCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MembershipPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'category',
        'description',
        'duration_days',
        'price_cents',
        'vat_rate',
        'freeze_days_allowed',
        'visits_included',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'category' => MembershipPlanCategory::class,
            'duration_days' => 'integer',
            'price_cents' => 'integer',
            'vat_rate' => 'float',
            'freeze_days_allowed' => 'integer',
            'visits_included' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }
}
