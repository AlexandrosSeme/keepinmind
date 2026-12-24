<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Services;

use App\Modules\Analytics\Models\AppPageView;
use App\Modules\Attendance\Models\Visit;
use App\Modules\Members\Models\Member;
use App\Modules\Portal\Models\PortalDevice;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AnalyticsQueryService
{
    /**
     * @return array<string, mixed>
     */
    public function overview(string $period): array
    {
        [$from, $to] = $this->range($period);
        $views = $this->inRange($from, $to);

        $sessions = (clone $views)->distinct('session_key')->count('session_key');
        $people = (clone $views)
            ->whereNotNull('user_id')
            ->distinct('user_id')
            ->count('user_id');

        return [
            'period' => $period,
            'from' => $from->toIso8601String(),
            'to' => $to->toIso8601String(),
            'views' => (clone $views)->count(),
            'sessions' => $sessions,
            'people' => $people,
            'staff_sessions' => (clone $views)->where('actor_kind', 'staff')->distinct('session_key')->count('session_key'),
            'member_sessions' => (clone $views)->where('actor_kind', 'member')->distinct('session_key')->count('session_key'),
            'guest_sessions' => (clone $views)->where('actor_kind', 'guest')->distinct('session_key')->count('session_key'),
            'mobile_sessions' => (clone $views)->where('device', 'mobile')->distinct('session_key')->count('session_key'),
            'desktop_sessions' => (clone $views)->where('device', 'desktop')->distinct('session_key')->count('session_key'),
            'top_pages' => $this->topPages($from, $to),
            'top_people' => $this->topPeople($from, $to),
            'timeline' => $this->timeline($from, $to, $period),
            'pwa' => $this->pwaInstalls($from, $to),
            'pending_devices' => $this->pendingDevices(),
        ];
    }

    /**
     * @return array{data: list<array<string, mixed>>, meta: array<string, int>}
     */
    public function sessions(string $period, ?string $kind, ?string $search, int $page, int $perPage): array
    {
        [$from, $to] = $this->range($period);
        $matchingKeys = AppPageView::query()
            ->whereBetween('created_at', [$from, $to])
            ->when($search, function (Builder $query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function (Builder $inner) use ($like): void {
                    $inner->where('actor_name', 'like', $like)
                        ->orWhere('actor_email', 'like', $like)
                        ->orWhere('actor_phone', 'like', $like)
                        ->orWhere('member_code', 'like', $like)
                        ->orWhere('path', 'like', $like);
                });
            })
            ->distinct()
            ->pluck('session_key');

        $latestIds = AppPageView::query()
            ->selectRaw('MAX(id) as id')
            ->whereBetween('created_at', [$from, $to])
            ->whereIn('session_key', $matchingKeys)
            ->groupBy('session_key')
            ->pluck('id');

        $latestAll = AppPageView::query()
            ->whereIn('id', $latestIds)
            ->when($kind, fn (Builder $query) => $query->where('actor_kind', $kind))
            ->orderByDesc('created_at')
            ->get();

        $total = $latestAll->count();
        $latest = $latestAll->slice(($page - 1) * $perPage, $perPage)->values()->keyBy('session_key');

        $stats = AppPageView::query()
            ->selectRaw('session_key, COUNT(*) as views, MIN(created_at) as started_at, MAX(created_at) as last_seen_at')
            ->whereIn('session_key', $latest->keys())
            ->whereBetween('created_at', [$from, $to])
            ->groupBy('session_key')
            ->get()
            ->keyBy('session_key');

        $flags = $this->memberDeviceFlags($latest->pluck('member_id')->filter()->unique()->values());

        $rows = $latest->map(function (AppPageView $view) use ($stats, $flags): array {
            $stat = $stats->get($view->session_key);
            $row = $this->sessionRow($view, $stat);
            $row['device_alert'] = $view->member_id ? ($flags[$view->member_id] ?? null) : null;

            return $row;
        })->values()->all();

        return [
            'data' => $rows,
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => max(1, (int) ceil($total / $perPage)),
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function session(string $sessionKey): ?array
    {
        $views = AppPageView::query()
            ->where('session_key', $sessionKey)
            ->orderBy('created_at')
            ->get();

        if ($views->isEmpty()) {
            return null;
        }

        /** @var AppPageView $latest */
        $latest = $views->last();

        $session = $this->sessionRow($latest, (object) [
            'views' => $views->count(),
            'started_at' => $views->first()?->created_at,
            'last_seen_at' => $latest->created_at,
        ]);
        $session['device_alert'] = $latest->member_id
            ? ($this->memberDeviceFlags(collect([$latest->member_id]))[$latest->member_id] ?? null)
            : null;

        return [
            'session' => $session,
            'member' => $latest->member_id ? $this->memberContext((int) $latest->member_id) : null,
            'pages' => $views->map(fn (AppPageView $view): array => [
                'id' => $view->id,
                'path' => $view->path,
                'query' => $view->query,
                'title' => $view->title,
                'referrer' => $view->referrer,
                'hostname' => $view->hostname,
                'created_at' => $view->created_at?->toIso8601String(),
            ])->all(),
        ];
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function range(string $period): array
    {
        $to = CarbonImmutable::now();
        $from = match ($period) {
            '7d' => $to->subDays(7),
            '30d' => $to->subDays(30),
            default => $to->startOfDay(),
        };

        return [$from, $to];
    }

    private function inRange(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return AppPageView::query()->whereBetween('created_at', [$from, $to]);
    }

    /**
     * @return list<array{path: string, views: int}>
     */
    private function topPages(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return $this->inRange($from, $to)
            ->selectRaw('path, COUNT(*) as views')
            ->groupBy('path')
            ->orderByDesc('views')
            ->limit(8)
            ->get()
            ->map(fn ($row): array => [
                'path' => (string) $row->path,
                'views' => (int) $row->views,
            ])
            ->all();
    }

    /**
     * @return list<array{name: string, role: string|null, kind: string, views: int}>
     */
    private function topPeople(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return $this->inRange($from, $to)
            ->whereNotNull('user_id')
            ->selectRaw('user_id, actor_name, actor_role, actor_kind, COUNT(*) as views')
            ->groupBy('user_id', 'actor_name', 'actor_role', 'actor_kind')
            ->orderByDesc('views')
            ->limit(8)
            ->get()
            ->map(fn ($row): array => [
                'name' => (string) ($row->actor_name ?: '—'),
                'role' => $row->actor_role,
                'kind' => (string) $row->actor_kind,
                'views' => (int) $row->views,
            ])
            ->all();
    }

    /**
     * Hourly buckets for today, daily buckets for longer periods.
     *
     * @return list<array{bucket: string, label: string, sessions: int, views: int}>
     */
    private function timeline(CarbonImmutable $from, CarbonImmutable $to, string $period): array
    {
        $hourly = $period === 'today';
        $buckets = [];
        $cursor = $hourly ? $from->startOfDay() : $from->startOfDay();
        $end = $hourly ? $to->startOfHour() : $to->startOfDay();

        while ($cursor <= $end) {
            $key = $hourly ? $cursor->format('Y-m-d H:00') : $cursor->toDateString();
            $buckets[$key] = [
                'bucket' => $key,
                'label' => $hourly ? $cursor->format('H:00') : $cursor->format('d/m'),
                'sessions' => [],
                'views' => 0,
            ];
            $cursor = $hourly ? $cursor->addHour() : $cursor->addDay();
        }

        $rows = $this->inRange($from, $to)->get(['session_key', 'created_at']);
        foreach ($rows as $row) {
            $at = CarbonImmutable::parse($row->created_at);
            $key = $hourly ? $at->format('Y-m-d H:00') : $at->toDateString();
            if (! isset($buckets[$key])) {
                continue;
            }
            $buckets[$key]['views']++;
            $buckets[$key]['sessions'][$row->session_key] = true;
        }

        return array_values(array_map(
            static fn (array $bucket): array => [
                'bucket' => $bucket['bucket'],
                'label' => $bucket['label'],
                'sessions' => count($bucket['sessions']),
                'views' => $bucket['views'],
            ],
            $buckets,
        ));
    }

    /**
     * People who opened Melos as an installed home-screen app.
     * The roster is all-time: an install stays visible after the selected period.
     *
     * @return array<string, mixed>
     */
    private function pwaInstalls(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = AppPageView::query()
            ->where('standalone', true)
            ->orderByDesc('created_at')
            ->get([
                'user_id',
                'member_id',
                'actor_name',
                'actor_kind',
                'actor_role',
                'member_code',
                'device',
                'os',
                'browser',
                'session_key',
                'created_at',
            ]);

        $people = [];
        foreach ($rows as $row) {
            $key = $row->user_id
                ? 'user:'.$row->user_id
                : 'guest:'.($row->device ?: 'unknown').'|'.($row->os ?: 'unknown').'|'.($row->browser ?: 'unknown');

            if (! isset($people[$key])) {
                $people[$key] = [
                    'user_id' => $row->user_id,
                    'member_id' => $row->member_id,
                    'name' => $row->actor_name,
                    'kind' => $row->actor_kind ?: 'guest',
                    'role' => $row->actor_role,
                    'member_code' => $row->member_code,
                    'device' => $row->device,
                    'os' => $row->os,
                    'browser' => $row->browser,
                    'platform' => $this->pwaPlatform($row->os, $row->device),
                    'opens' => 0,
                    'sessions' => [],
                    'last_seen_at' => $row->created_at?->toIso8601String(),
                    'opened_in_period' => false,
                ];
            }

            $people[$key]['opens']++;
            $people[$key]['sessions'][$row->session_key] = true;
            if ($row->created_at !== null && $row->created_at->betweenIncluded($from, $to)) {
                $people[$key]['opened_in_period'] = true;
            }
        }

        $installs = array_values(array_map(
            static function (array $person): array {
                $person['sessions'] = count($person['sessions']);

                return $person;
            },
            $people,
        ));

        $devices = ['ios' => 0, 'android' => 0, 'desktop' => 0, 'other' => 0];
        $audience = ['staff' => 0, 'member' => 0, 'guest' => 0];
        foreach ($installs as $person) {
            $devices[$person['platform']] = ($devices[$person['platform']] ?? 0) + 1;
            $kind = in_array($person['kind'], ['staff', 'member', 'guest'], true) ? $person['kind'] : 'guest';
            $audience[$kind]++;
        }

        return [
            'people' => count($installs),
            'members' => $audience['member'],
            'staff' => $audience['staff'],
            'guests' => $audience['guest'],
            'opened_in_period' => count(array_filter($installs, static fn (array $person): bool => $person['opened_in_period'])),
            'devices' => [
                ['key' => 'ios', 'people' => $devices['ios']],
                ['key' => 'android', 'people' => $devices['android']],
                ['key' => 'desktop', 'people' => $devices['desktop']],
                ['key' => 'other', 'people' => $devices['other']],
            ],
            'installs' => $installs,
        ];
    }

    private function pwaPlatform(?string $os, ?string $device): string
    {
        $os = strtolower((string) $os);
        if (str_contains($os, 'ios') || str_contains($os, 'iphone') || str_contains($os, 'ipad')) {
            return 'ios';
        }
        if (str_contains($os, 'android')) {
            return 'android';
        }
        if ($device === 'desktop' || str_contains($os, 'mac') || str_contains($os, 'windows') || str_contains($os, 'linux')) {
            return 'desktop';
        }

        return 'other';
    }

    /**
     * @return array<string, mixed>
     */
    private function sessionRow(AppPageView $view, mixed $stat): array
    {
        return [
            'session_key' => $view->session_key,
            'kind' => $view->actor_kind,
            'user_id' => $view->user_id,
            'member_id' => $view->member_id,
            'name' => $view->actor_name,
            'email' => $view->actor_email,
            'phone' => $view->actor_phone,
            'role' => $view->actor_role,
            'member_code' => $view->member_code,
            'profile' => $view->actor_profile,
            'path' => $view->path,
            'query' => $view->query,
            'title' => $view->title,
            'referrer' => $view->referrer,
            'device' => $view->device,
            'os' => $view->os,
            'browser' => $view->browser,
            'language' => $view->language,
            'timezone' => $view->timezone,
            'screen' => $view->screen,
            'viewport' => $view->viewport,
            'pixel_ratio' => $view->pixel_ratio,
            'hostname' => $view->hostname,
            'ip' => $view->ip,
            'user_agent' => $view->user_agent,
            'standalone' => $view->standalone,
            'touch' => $view->touch,
            'device_alert' => null,
            'views' => (int) ($stat->views ?? 1),
            'started_at' => isset($stat->started_at) ? CarbonImmutable::parse($stat->started_at)->toIso8601String() : $view->created_at?->toIso8601String(),
            'last_seen_at' => isset($stat->last_seen_at) ? CarbonImmutable::parse($stat->last_seen_at)->toIso8601String() : $view->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function pendingDevices(): array
    {
        return PortalDevice::query()
            ->with('member.user')
            ->where('status', PortalDevice::STATUS_PENDING)
            ->orderByDesc('last_used_at')
            ->limit(20)
            ->get()
            ->map(fn (PortalDevice $device): array => [
                'id' => $device->id,
                'member_id' => $device->member_id,
                'member_name' => trim(($device->member?->first_name ?? '').' '.($device->member?->last_name ?? '')),
                'member_code' => $device->member?->code,
                'phone' => $device->member?->phone,
                'label' => $device->displayLabel(),
                'platform' => $device->platform,
                'browser' => $device->browser,
                'short_id' => $device->shortId(),
                'kind' => PortalDevice::query()
                    ->where('member_id', $device->member_id)
                    ->where('status', PortalDevice::STATUS_APPROVED)
                    ->where('id', '!=', $device->id)
                    ->exists() ? 'extra' : 'first',
                'last_used_at' => $device->last_used_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, mixed>  $memberIds
     * @return array<int, array{pending: int, pending_extra: int, devices: int, shared: bool}>
     */
    private function memberDeviceFlags(Collection $memberIds): array
    {
        if ($memberIds->isEmpty()) {
            return [];
        }

        $devices = PortalDevice::query()
            ->whereIn('member_id', $memberIds)
            ->get(['id', 'member_id', 'device_uuid', 'status']);

        $sharedUuids = PortalDevice::query()
            ->whereIn('device_uuid', $devices->pluck('device_uuid')->unique())
            ->selectRaw('device_uuid, COUNT(DISTINCT member_id) as members')
            ->groupBy('device_uuid')
            ->having('members', '>', 1)
            ->pluck('device_uuid')
            ->all();

        $flags = [];
        foreach ($devices->groupBy('member_id') as $memberId => $rows) {
            $pending = $rows->where('status', PortalDevice::STATUS_PENDING);
            $flags[(int) $memberId] = [
                'pending' => $pending->count(),
                'pending_extra' => $rows->contains(fn (PortalDevice $device): bool => $device->status === PortalDevice::STATUS_APPROVED)
                    ? $pending->count()
                    : 0,
                'devices' => $rows->count(),
                'shared' => $rows->contains(fn (PortalDevice $device): bool => in_array($device->device_uuid, $sharedUuids, true)),
            ];
        }

        return $flags;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function memberContext(int $memberId): ?array
    {
        $member = Member::query()
            ->with(['user', 'currentMembership.plan', 'portalDevices'])
            ->find($memberId);

        if ($member === null) {
            return null;
        }

        $membership = $member->currentMembership;
        $lastVisit = Visit::query()
            ->where('member_id', $member->id)
            ->orderByDesc('checked_in_at')
            ->first();
        $checkIns = Visit::query()
            ->where('member_id', $member->id)
            ->where('checked_in_at', '>=', now()->subDays(30))
            ->count();

        $uuids = $member->portalDevices->pluck('device_uuid');
        $shared = PortalDevice::query()
            ->with('member')
            ->whereIn('device_uuid', $uuids)
            ->where('member_id', '!=', $member->id)
            ->get()
            ->groupBy('device_uuid');

        return [
            'id' => $member->id,
            'code' => $member->code,
            'package_name' => $membership?->plan?->name,
            'membership_status' => $membership?->status?->value ?? $membership?->status,
            'membership_starts_at' => $membership?->starts_at?->toDateString(),
            'membership_ends_at' => $membership?->ends_at?->toDateString(),
            'last_check_in_at' => $lastVisit?->checked_in_at?->toIso8601String(),
            'check_ins_30d' => $checkIns,
            'devices' => $member->portalDevices
                ->sortByDesc('last_used_at')
                ->values()
                ->map(function (PortalDevice $device) use ($member, $shared): array {
                    $others = $shared->get($device->device_uuid, collect());

                    return [
                        'id' => $device->id,
                        'label' => $device->displayLabel(),
                        'status' => $device->status,
                        'platform' => $device->platform,
                        'browser' => $device->browser,
                        'short_id' => $device->shortId(),
                        'kind' => $member->portalDevices->contains(
                            fn (PortalDevice $other): bool => $other->status === PortalDevice::STATUS_APPROVED && $other->id !== $device->id,
                        ) ? 'extra' : 'first',
                        'last_used_at' => $device->last_used_at?->toIso8601String(),
                        'used_by_others' => $others->isNotEmpty(),
                        'other_members' => $others
                            ->map(fn (PortalDevice $other): string => trim(($other->member?->first_name ?? '').' '.($other->member?->last_name ?? '')))
                            ->filter()
                            ->unique()
                            ->values()
                            ->all(),
                    ];
                })
                ->all(),
        ];
    }
}
