<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Services;

use App\Modules\Analytics\Models\AppPageView;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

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

        $rows = $latest->map(function (AppPageView $view) use ($stats): array {
            $stat = $stats->get($view->session_key);

            return $this->sessionRow($view, $stat);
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

        return [
            'session' => $this->sessionRow($latest, (object) [
                'views' => $views->count(),
                'started_at' => $views->first()?->created_at,
                'last_seen_at' => $latest->created_at,
            ]),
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
            'views' => (int) ($stat->views ?? 1),
            'started_at' => isset($stat->started_at) ? CarbonImmutable::parse($stat->started_at)->toIso8601String() : $view->created_at?->toIso8601String(),
            'last_seen_at' => isset($stat->last_seen_at) ? CarbonImmutable::parse($stat->last_seen_at)->toIso8601String() : $view->created_at?->toIso8601String(),
        ];
    }
}
