<?php

declare(strict_types=1);

namespace App\Modules\Members\Models;

use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Members\Models\Enums\CardStatus;
use App\Modules\Members\Models\Enums\MemberStatus;
use App\Modules\Memberships\Models\Membership;
use App\Modules\Payments\Models\Payment;
use App\Modules\Attendance\Models\Visit;
use App\Modules\Portal\Models\PortalDevice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Member extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'uuid',
        'code',
        'first_name',
        'last_name',
        'email_enabled',
        'email_opted_out_at',
        'birth_date',
        'gender',
        'address',
        'notes',
        'onboarding',
        'home_phone',
        'status',
        'card_status',
        'joined_at',
        'card_number',
        'photo_path',
        'medical_document',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date:Y-m-d',
            'onboarding' => 'array',
            'medical_document' => 'array',
            'joined_at' => 'date:Y-m-d',
            'email_enabled' => 'boolean',
            'email_opted_out_at' => 'datetime',
            'status' => MemberStatus::class,
            'card_status' => CardStatus::class,
        ];
    }

    /** @var array<int, string> */
    protected $hidden = [];

    /**
     * Email, phone and password belong on users. They are accepted on create
     * (tests, imports) and moved onto the identity user before insert.
     *
     * @var array<string, mixed>
     */
    private array $pendingIdentity = [];

    /**
     * @param  array<string, mixed>  $attributes
     * @return $this
     */
    public function fill(array $attributes)
    {
        foreach (['email', 'phone', 'password'] as $key) {
            if (array_key_exists($key, $attributes)) {
                $this->pendingIdentity[$key] = $attributes[$key];
                unset($attributes[$key]);
            }
        }

        return parent::fill($attributes);
    }

    /**
     * @return array<string, mixed>
     */
    public function pullIdentity(): array
    {
        $identity = $this->pendingIdentity;
        $this->pendingIdentity = [];

        return $identity;
    }

    private static function nullableString(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    public function getEmailAttribute(): ?string
    {
        return $this->attributes['email'] ?? $this->user?->email;
    }

    public function getPhoneAttribute(): ?string
    {
        return $this->attributes['phone'] ?? $this->user?->phone;
    }

    protected static function booted(): void
    {
        static::creating(function (Member $member): void {
            $member->uuid ??= (string) Str::uuid();

            if ($member->code === null) {
                $member->code = sprintf('M-%04d', ((int) static::withTrashed()->max('id')) + 1);
            }

            $member->card_status ??= CardStatus::Active->value;

            $identity = $member->pullIdentity();
            $raw = $member->getAttributes();
            $email = self::nullableString($identity['email'] ?? $raw['email'] ?? null);
            $phone = self::nullableString($identity['phone'] ?? $raw['phone'] ?? null);
            $password = self::nullableString($identity['password'] ?? $raw['password'] ?? null);
            $member->offsetUnset('password');
            $member->offsetUnset('email');
            $member->offsetUnset('phone');

            if ($member->user_id === null) {
                // Direct model creation (tests, imports, seeders) still gets a
                // proper identity user. The application service does this
                // explicitly; this guard keeps the invariant everywhere.
                User::purgeTrashedMatching($email, $phone);
                $role = Role::query()->firstOrCreate(
                    ['slug' => Role::MEMBER],
                    ['name' => 'Member', 'label' => 'Gym member / portal access'],
                );

                $user = User::query()->create([
                    'email' => $email,
                    'phone' => $phone,
                    'password' => $password,
                    'role_id' => $role->id,
                    'is_active' => $member->status !== MemberStatus::Inactive,
                ]);

                $member->user_id = $user->id;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * The newest membership that is not cancelled (active, frozen, expired or future).
     * Newest is by id so a package just recorded with past dates still shows,
     * even when an older expired package happens to end later.
     */
    public function currentMembership(): HasOne
    {
        return $this->hasOne(Membership::class)
            ->whereNot('status', 'cancelled')
            ->latestOfMany();
    }

    /**
     * Walk-in portal signup that reception has not checked yet.
     * A package on the card is the approval: until then the door stays shut.
     */
    public function awaitingPortalApproval(): bool
    {
        $this->loadMissing('currentMembership');

        return is_array($this->onboarding)
            && $this->onboarding !== []
            && $this->currentMembership === null;
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    /** Devices (browser installs) signed into the member portal. */
    public function portalDevices(): HasMany
    {
        return $this->hasMany(PortalDevice::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(\App\Modules\Classes\Models\ClassBooking::class);
    }

    public function isCardActive(): bool
    {
        return $this->card_status === CardStatus::Active;
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%'.$term.'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('first_name', 'like', $like)
                ->orWhere('last_name', 'like', $like)
                ->orWhere('code', 'like', $like)
                ->orWhere('card_number', 'like', $like)
                ->orWhereHas('user', fn (Builder $user) => $user
                    ->where('email', 'like', $like)
                    ->orWhere('phone', 'like', $like));
        });
    }
}
