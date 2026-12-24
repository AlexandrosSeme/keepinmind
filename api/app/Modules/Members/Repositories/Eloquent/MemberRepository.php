<?php

declare(strict_types=1);

namespace App\Modules\Members\Repositories\Eloquent;

use App\Core\Shared\Http\QueryParameters;
use App\Modules\Members\Models\Enums\MemberStatus;
use App\Modules\Members\Models\Member;
use App\Modules\Members\Repositories\Contracts\MemberRepositoryContract;
use App\Modules\Memberships\Support\ExpiringSoon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MemberRepository implements MemberRepositoryContract
{
    public function paginate(QueryParameters $params): LengthAwarePaginator
    {
        return Member::query()
            ->with(['user', 'currentMembership.plan', 'portalDevices'])
            ->leftJoin('users', 'users.id', '=', 'members.user_id')
            ->select('members.*')
            ->when($params->search !== null, fn ($query) => $query->search($params->search))
            ->when(isset($params->filters['status']), fn ($query) => $query->where('members.status', $params->filters['status']))
            ->when(($params->filters['visited_this_week'] ?? null) === '1', fn ($query) => $query
                ->whereHas('visits', fn ($visits) => $visits->where('checked_in_at', '>=', now()->startOfWeek())))
            ->when(($params->filters['unpaid'] ?? null) === '1', fn ($query) => $query
                ->whereExists(fn ($sub) => $sub
                    ->select(DB::raw(1))
                    ->from('invoices')
                    ->whereColumn('invoices.member_id', 'members.id')
                    ->whereIn('invoices.status', ['issued', 'partially_paid', 'overdue'])))
            ->when(isset($params->filters['membership']), function ($query) use ($params) {
                $query->whereHas('currentMembership', function ($membership) use ($params) {
                    if ($params->filters['membership'] === 'active') {
                        $membership->whereNotIn('status', ['cancelled', 'expired'])
                            ->whereDate('ends_at', '>=', now()->toDateString());
                    } elseif ($params->filters['membership'] === 'expiring') {
                        $days = ExpiringSoon::days();
                        if ($days < 1) {
                            $membership->whereRaw('1 = 0');
                        } else {
                            $membership->whereNotIn('status', ['cancelled'])
                                ->whereBetween('ends_at', [now()->toDateString(), now()->addDays($days)->toDateString()]);
                        }
                    } elseif ($params->filters['membership'] === 'none') {
                        $membership->where('status', 'cancelled');
                    }
                });
            })
            ->orderBy($this->sortColumn($params->sort), $params->direction)
            ->paginate($params->perPage, page: $params->page);
    }

    private function sortColumn(string $sort): string
    {
        return match ($sort) {
            'email', 'phone' => 'users.'.$sort,
            'name', 'full_name' => 'members.first_name',
            default => 'members.'.$sort,
        };
    }

    public function findById(int $id): ?Member
    {
        return Member::query()->with(['user', 'currentMembership.plan'])->find($id);
    }

    public function findByCode(string $code): ?Member
    {
        return Member::query()
            ->with(['user', 'currentMembership.plan'])
            ->where('uuid', $code)
            ->orWhere('code', $code)
            ->orWhere('card_number', $code)
            ->first();
    }

    public function findByPhone(string $phone): ?Member
    {
        $digits = self::phoneDigits($phone);

        if ($digits === '') {
            return null;
        }

        // Normalize the input to its local form so both stored variants
        // (+30… and bare …) match regardless of how each side was typed.
        $local = strlen($digits) === 12 && str_starts_with($digits, '30')
            ? substr($digits, 2)
            : $digits;

        if ($local === '') {
            return null;
        }

        // Strip common phone formatting characters inside SQL so the
        // comparison works on raw digits (portable across SQLite/MySQL).
        $normalized = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(users.phone, ' ', ''), '-', ''), '.', ''), '(', ''), ')', ''), '+', '')";

        return Member::query()
            ->whereHas('user', function ($query) use ($normalized, $local): void {
                $query->whereNotNull('phone')
                    ->whereRaw("({$normalized} = ? OR {$normalized} = ?)", [$local, '30'.$local]);
            })
            ->first()
            ?->loadMissing(['user', 'currentMembership.plan']);
    }

    /**
     * Strips everything but digits from a phone number.
     */
    private static function phoneDigits(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone) ?? '';
    }

    public function create(array $attributes): Member
    {
        return DB::transaction(function () use ($attributes) {
            return Member::query()->create($attributes);
        });
    }

    public function update(Member $member, array $attributes): Member
    {
        $member->fill($attributes)->save();

        return $member->refresh();
    }

    public function softDelete(Member $member): void
    {
        $member->delete();
    }

    public function cardNumberInUse(string $cardNumber, ?int $ignoreMemberId = null): bool
    {
        return Member::query()
            ->where('card_number', $cardNumber)
            ->when($ignoreMemberId !== null, fn ($query) => $query->where('id', '!=', $ignoreMemberId))
            ->exists();
    }

    public function nextCode(): string
    {
        $lastId = (int) Member::withTrashed()->max('id');

        return sprintf('M-%04d', $lastId + 1);
    }
}
