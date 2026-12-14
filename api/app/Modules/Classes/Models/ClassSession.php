<?php

declare(strict_types=1);

namespace App\Modules\Classes\Models;

use App\Modules\Classes\Models\Enums\SessionStatus;
use App\Modules\Classes\Models\Enums\SessionType;
use App\Modules\Staff\Models\StaffMember;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'class_type_id',
        'type',
        'title',
        'description',
        'trainer_id',
        'starts_at',
        'ends_at',
        'capacity',
        'color',
        'status',
        'room',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'capacity' => 'integer',
            'status' => SessionStatus::class,
            'type' => SessionType::class,
        ];
    }

    public function classType(): BelongsTo
    {
        return $this->belongsTo(ClassType::class);
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'trainer_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(ClassBooking::class);
    }

    public function activeBookings(): HasMany
    {
        return $this->bookings()->where('status', 'booked');
    }

    public function bookedCount(): int
    {
        return (int) $this->activeBookings()->count();
    }

    public function spotsLeft(): int
    {
        return max(0, $this->capacity - $this->bookedCount());
    }

    /**
     * Title shown to clients: the explicit title (personal training,
     * appointment, event) or the linked class type's name.
     */
    public function displayTitle(): string
    {
        return $this->title ?? $this->classType?->name ?? 'Session';
    }

    /**
     * Color for the calendar: the session override, otherwise the class type.
     */
    public function displayColor(): ?string
    {
        return $this->color ?? $this->classType?->color;
    }

    /**
     * The instructor's first name as printed on the schedule (e.g. "Τζένη").
     */
    public function instructorFirstName(): ?string
    {
        return $this->trainer?->first_name;
    }
}
