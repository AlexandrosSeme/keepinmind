<?php

declare(strict_types=1);

namespace App\Modules\Members\Services;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Core\Shared\Http\QueryParameters;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Members\DTOs\MemberData;
use App\Modules\Members\Events\MemberRegistered;
use App\Modules\Members\Models\Enums\CardStatus;
use App\Modules\Members\Models\Member;
use App\Modules\Members\Repositories\Contracts\MemberRepositoryContract;
use App\Modules\Memberships\Models\Enums\MembershipStatus;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MemberService
{
    public function __construct(
        private readonly MemberRepositoryContract $members,
    ) {}

    public function paginate(QueryParameters $params): LengthAwarePaginator
    {
        return $this->members->paginate($params);
    }

    public function findById(int $id): Member
    {
        $member = $this->members->findById($id);

        if ($member === null) {
            throw DomainRuleViolationException::because('Member not found.');
        }

        return $member;
    }

    /**
     * Resolves a member by QR uuid, member code or card number (check-in flow).
     */
    public function findByCode(string $code): ?Member
    {
        return $this->members->findByCode($code);
    }

    public function phoneRegistered(string $phone): bool
    {
        return $this->members->findByPhone($phone) !== null;
    }

    public function create(MemberData $data, ?int $createdBy, bool $notify = true): Member
    {
        if ($data->cardNumber !== null && $this->members->cardNumberInUse($data->cardNumber)) {
            throw DomainRuleViolationException::because('This card number is already assigned to another member.');
        }

        $member = DB::transaction(function () use ($data, $createdBy, $notify): Member {
            User::purgeTrashedMatching($data->email, $data->phone);
            $user = $this->createUser($data);

            $member = $this->members->create([
                'user_id' => $user->id,
                'uuid' => Str::uuid()->toString(),
                'code' => $this->members->nextCode(),
                'first_name' => $data->firstName,
                'last_name' => $data->lastName,
                'birth_date' => $data->birthDate?->toDateString(),
                'gender' => $data->gender,
                'address' => $data->address,
                'notes' => $data->notes,
                'home_phone' => $data->homePhone,
                'status' => $data->status->value,
                'card_status' => ($data->cardStatus ?? CardStatus::Active)->value,
                'joined_at' => ($data->joinedAt ?? now())->toDateString(),
                'card_number' => $data->cardNumber,
                'created_by' => $createdBy,
            ]);

            if ($notify) {
                MemberRegistered::dispatch($member);
            }

            return $member;
        });

        return $member->loadMissing(['user', 'currentMembership.plan']);
    }

    /**
     * Someone at the door who is not on the imported list. No package, no
     * SMS and no email — they can open the portal, and the door stays shut
     * until reception assigns dates.
     */
    /**
     * @param  array<string, mixed>  $onboarding
     */
    public function registerWalkIn(
        string $firstName,
        string $lastName,
        string $phone,
        ?CarbonImmutable $birthDate = null,
        ?string $email = null,
        array $onboarding = [],
        ?string $address = null,
        ?string $homePhone = null,
    ): Member {
        return DB::transaction(function () use ($firstName, $lastName, $phone, $birthDate, $email, $onboarding, $address, $homePhone): Member {
            if ($this->members->findByPhone($phone) !== null) {
                throw DomainRuleViolationException::because('This phone number is already on the member list. Sign in with it.');
            }

            $member = $this->create(new MemberData(
                firstName: trim($firstName),
                lastName: trim($lastName),
                phone: trim($phone),
                email: $email !== null && trim($email) !== '' ? trim($email) : null,
                homePhone: $homePhone !== null && trim($homePhone) !== '' ? trim($homePhone) : null,
                birthDate: $birthDate,
                address: $address !== null && trim($address) !== '' ? trim($address) : null,
                joinedAt: CarbonImmutable::today(),
                notes: 'Signed up from the portal. No package yet.',
            ), null, false);

            if ($onboarding !== []) {
                $member->forceFill(['onboarding' => $onboarding])->save();
            }

            return $member->refresh();
        });
    }

    public function update(Member $member, MemberData $data): Member
    {
        if ($data->cardNumber !== null && $this->members->cardNumberInUse($data->cardNumber, $member->id)) {
            throw DomainRuleViolationException::because('This card number is already assigned to another member.');
        }

        DB::transaction(function () use ($member, $data): void {
            $this->syncUser($member, $data);

            $this->members->update($member, [
                'first_name' => $data->firstName,
                'last_name' => $data->lastName,
                'birth_date' => $data->birthDate?->toDateString(),
                'gender' => $data->gender,
                'address' => $data->address,
                'notes' => $data->notes,
                'home_phone' => $data->homePhone,
                'status' => $data->status->value,
                'card_status' => ($data->cardStatus ?? $member->card_status)->value,
                'joined_at' => $data->joinedAt?->toDateString() ?? $member->joined_at?->toDateString(),
                'card_number' => $data->cardNumber,
            ]);
        });

        return $member->refresh()->loadMissing(['user', 'currentMembership.plan']);
    }

    public function delete(Member $member): void
    {
        DB::transaction(function () use ($member): void {
            $user = User::withTrashed()->find($member->user_id);

            $member->memberships()
                ->whereNotIn('status', [
                    MembershipStatus::Cancelled->value,
                    MembershipStatus::Expired->value,
                ])
                ->update([
                    'status' => MembershipStatus::Cancelled->value,
                    'cancelled_at' => now()->toDateString(),
                ]);

            $this->members->softDelete($member);
            $user?->removeLogin();
        });
    }

    private function createUser(MemberData $data): User
    {
        return User::query()->create([
            ...$this->userAttributes($data),
            'role_id' => $this->memberRoleId(),
        ]);
    }

    private function syncUser(Member $member, MemberData $data): void
    {
        $attributes = $this->userAttributes($data);

        if ($member->user === null) {
            $user = User::query()->create([
                ...$attributes,
                'password' => $attributes['password'] ?? null,
                'role_id' => $this->memberRoleId(),
            ]);

            $member->forceFill(['user_id' => $user->id])->save();

            return;
        }

        $member->user->fill($attributes)->save();
    }

    /**
     * Login fields only. The display name lives on the member profile.
     *
     * @return array<string, mixed>
     */
    private function userAttributes(MemberData $data): array
    {
        $attributes = [
            'email' => $data->email,
            'phone' => $data->phone,
            'is_active' => $data->status->value !== 'inactive',
        ];

        if (is_string($data->password) && $data->password !== '') {
            $attributes['password'] = $data->password;
        }

        return $attributes;
    }

    private function memberRoleId(): int
    {
        return (int) Role::query()->firstOrCreate(
            ['slug' => Role::MEMBER],
            ['name' => 'Member', 'label' => 'Gym member / portal access'],
        )->id;
    }
}
