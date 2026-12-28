<?php

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use App\Modules\Identity\Notifications\ResetPasswordNotification;
use App\Modules\Members\Models\Member;
use App\Modules\Staff\Models\StaffMember;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;
    use SoftDeletes;

    protected $fillable = [
        'email',
        'password',
        'role_id',
        'is_active',
        'phone',
        'phone_verified_at',
        'last_sign_in_at',
        'portal_pin',
        'portal_pin_attempts',
        'portal_pin_locked_until',
    ];

    protected $hidden = [
        'password',
        'portal_pin',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'password' => 'hashed',
            'portal_pin' => 'hashed',
            'portal_pin_attempts' => 'integer',
            'portal_pin_locked_until' => 'datetime',
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'last_sign_in_at' => 'datetime',
        ];
    }

    public function hasPortalPin(): bool
    {
        return filled($this->portal_pin);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function member(): HasOne
    {
        return $this->hasOne(Member::class);
    }

    public function staffMember(): HasOne
    {
        return $this->hasOne(StaffMember::class, 'user_id');
    }

    /**
     * Display name derived from the linked profile. Users are identity-only,
     * so the name is never stored on the account itself.
     */
    public function getNameAttribute(): ?string
    {
        // Users list eager-loads both profiles. A staff account has a null
        // member relation, so the role decides which profile owns the name.
        $profile = $this->isMember()
            ? $this->member
            : ($this->staffMember ?? $this->member);

        if ($profile !== null) {
            $name = trim($profile->first_name.' '.$profile->last_name);
            if ($name !== '') {
                return $name;
            }
        }

        return $this->email;
    }

    public function isMember(): bool
    {
        return $this->role?->slug === Role::MEMBER;
    }

    /**
     * Soft-deleted logins still occupy the unique email and phone.
     * Remove those rows so the same person can be entered again.
     */
    public static function purgeTrashedMatching(?string $email, ?string $phone = null): void
    {
        $email = is_string($email) && trim($email) !== '' ? trim($email) : null;
        $phone = is_string($phone) && trim($phone) !== '' ? trim($phone) : null;

        if ($email === null && $phone === null) {
            return;
        }

        static::onlyTrashed()
            ->where(function ($query) use ($email, $phone): void {
                if ($email !== null) {
                    $query->orWhere('email', $email);
                }
                if ($phone !== null) {
                    $query->orWhere('phone', $phone);
                }
            })
            ->get()
            ->each(function (User $user): void {
                $user->removeLogin();
            });
    }

    /** Drop the login for good, including tokens, so the email can be reused. */
    public function removeLogin(): void
    {
        $this->tokens()->delete();
        $this->forceDelete();
    }

    /**
     * The admin role bypasses the permission catalog entirely; every other
     * role is checked against its permission slugs.
     */
    public function hasPermission(string $permission): bool
    {
        if ($this->role?->slug === Role::ADMIN) {
            return true;
        }

        return $this->role()
            ->whereHas('permissions', fn ($query) => $query->where('slug', $permission))
            ->exists();
    }

    public function isAdmin(): bool
    {
        return $this->role?->slug === Role::ADMIN;
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
