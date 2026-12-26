<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class ActivityFeed
{
    public function __construct(private readonly IpArea $areas) {}

    public function read(array $input, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $columns = 'v.session_key, v.actor_name, v.device, v.os, v.browser, v.ip, v.timezone, v.hostname, v.path';
        $views = DB::table('app_page_views as v')
            ->whereBetween('v.created_at', [$from, $to])
            ->selectRaw("$columns, v.id, v.created_at, NULL as action, NULL as status");

        // Match an action to the page visible at that time, never a later page.
        $events = DB::table('analytics_events as e')
            ->leftJoin('app_page_views as v', function ($join) {
                $join->on('v.id', '=', DB::raw('(SELECT p.id FROM app_page_views p
                    WHERE p.session_key=e.session_key AND p.created_at<=e.created_at
                    AND (e.user_id IS NULL OR e.user_id=p.user_id)
                    ORDER BY p.created_at DESC,p.id DESC LIMIT 1)'));
            })
            ->whereBetween('e.created_at', [$from, $to])->whereNotNull('e.action')
            ->selectRaw("$columns, e.id, e.created_at, e.action, e.status");

        $feed = match ($input['kind'] ?? 'all') {
            'views' => $views, 'events' => $events, default => $views->unionAll($events),
        };
        $query = DB::query()->fromSub($feed, 'activity');
        $search = trim($input['search'] ?? '');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                foreach (['path', 'actor_name', 'ip', 'device', 'browser', 'os', 'action', 'hostname', 'timezone'] as $field) {
                    $q->orWhere($field, 'like', '%'.$search.'%');
                }
            });
        }
        $page = (int) ($input['page'] ?? 1);
        $dir = $input['dir'] ?? 'desc';
        $sort = $input['sort'] ?? 'time';
        if ($sort === 'area') {
            [$total,$offset] = $this->areaPage($query, $page, $dir);
        } else {
            $total = $query->count();
            $offset = ($page - 1) * 30;
            $column = match ($sort) {
                'activity' => DB::raw('COALESCE(action, path)'),
                'visit' => 'actor_name','ip' => 'ip','browser' => 'browser','device' => 'device',default => 'created_at',
            };
            $query->orderBy($column, $dir);
        }
        if ($sort !== 'time') {
            $query->orderByDesc('created_at');
        }
        $rows = $query->orderByDesc('id')->orderByDesc('action')->offset($offset)->limit(30)->get();

        return ['rows' => $rows->map(function ($row) {
            $row->area = $this->areas->lookup($row->ip);
            $row->created_at = CarbonImmutable::parse($row->created_at)->toIso8601String();

            return $row;
        }), 'total' => $total, 'last' => max(1, (int) ceil($total / 30))];
    }

    // Area is resolved locally. Rank distinct IPs and fetch only the groups overlapping this page.
    private function areaPage(Builder $query, int $page, string $dir): array
    {
        $groups = (clone $query)->selectRaw('ip, COUNT(*) as hits')->groupBy('ip')->orderBy('ip')->get()
            ->sortBy(fn ($group) => $this->areas->lookup($group->ip) ?? '', SORT_NATURAL | SORT_FLAG_CASE, $dir === 'desc');
        $offset = ($page - 1) * 30;
        $clauses = $ips = [];
        $remaining = 30;
        foreach ($groups as $group) {
            if (! $clauses && $offset >= $group->hits) {
                $offset -= $group->hits;

                continue;
            }
            $index = count($clauses);
            $clauses[] = $group->ip === null ? "WHEN ip IS NULL THEN $index" : "WHEN ip = ? THEN $index";
            if ($group->ip !== null) {
                $ips[] = $group->ip;
            }
            $remaining -= $group->hits - ($index === 0 ? $offset : 0);
            if ($remaining <= 0) {
                break;
            }
        }
        if (! $clauses) {
            $query->whereRaw('1=0');
        } else {
            $query->orderByRaw('CASE '.implode(' ', $clauses).' ELSE 31 END', $ips);
        }

        return [$groups->sum('hits'), $offset];
    }
}
