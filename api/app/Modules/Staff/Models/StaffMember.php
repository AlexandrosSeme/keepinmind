<?php

declare(strict_types=1);

namespace App\Modules\Staff\Models;

use App\Modules\Classes\Models\ClassSession;
use App\Modules\Identity\Models\User;
use App\Modules\Staff\Models\Enums\StaffPosition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class StaffMember extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'first_name',
        'last_name',
        'position',
        'email',
        'phone',
        'specialty',
        'hired_at',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'position' => StaffPosition::class,
            'hired_at' => 'date:Y-m-d',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ClassSession::class, 'trainer_id');
    }
}
