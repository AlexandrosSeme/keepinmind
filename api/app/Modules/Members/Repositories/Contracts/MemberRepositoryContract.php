<?php

declare(strict_types=1);

namespace App\Modules\Members\Repositories\Contracts;

use App\Core\Shared\Http\QueryParameters;
use App\Modules\Members\Models\Member;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface MemberRepositoryContract
{
    public function paginate(QueryParameters $params): LengthAwarePaginator;

    public function findById(int $id): ?Member;

    /**
     * Resolves a member by QR uuid, member code or RFID card number.
     */
    public function findByCode(string $code): ?Member;

    /**
     * Resolves a member by phone number, tolerating formatting differences
     * (spaces, dashes) and the Greek country code (+30) on either side.
     */
    public function findByPhone(string $phone): ?Member;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Member;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Member $member, array $attributes): Member;

    public function softDelete(Member $member): void;

    public function cardNumberInUse(string $cardNumber, ?int $ignoreMemberId = null): bool;

    public function nextCode(): string;
}
