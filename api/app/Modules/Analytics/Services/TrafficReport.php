<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Services;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

final class TrafficReport
{
    public function __construct(private readonly IpArea $areas) {}

    private const LOCAL = ['path', 'entry', 'exit', 'hostname', 'referrer', 'browser', 'os', 'device', 'screen', 'viewport', 'language', 'timezone', 'ip', 'actor_kind', 'standalone', 'touch', 'pixel_ratio'];

    private const CLOUD = ['path', 'entry', 'exit', 'hostname', 'referrer', 'domain', 'channel', 'event', 'browser', 'os', 'device', 'screen', 'language', 'country', 'region', 'city', 'utmSource', 'utmMedium', 'utmCampaign', 'utmContent', 'utmTerm'];

    public function read(string $host, string $type, CarbonImmutable $from, CarbonImmutable $to): array
    {
        if ($host === 'local') {
            abort_unless(in_array($type, self::LOCAL, true), 422);

            return $this->local($type, $from, $to);
        }

        abort_unless(in_array($host, config('analytics.hosts'), true) && in_array($type, self::CLOUD, true), 422);
        $key = config('analytics.umami_key');
        if (! $key) {
            return ['state' => 'missing'];
        }

        $site = config('analytics.website');
        $region = config('analytics.region');
        $base = 'https://api.umami.is/v1'.(in_array($region, ['eu', 'us'], true) ? '/'.$region : '').'/websites/'.rawurlencode($site);
        $params = ['startAt' => $from->getTimestampMs(), 'endAt' => $to->getTimestampMs(), 'hostname' => $host];
        $cache = 'umami:'.$site.':'.$host.':'.$from->timestamp.':'.intdiv($to->timestamp, 120);
        $client = Http::acceptJson()->withToken($key)->withoutRedirecting()->connectTimeout(3)->timeout(7);
        try {
            $stats = Cache::remember($cache.':stats', 120, function () use ($client, $base, $params) {
                $json = $client->get($base.'/stats', $params)->throw()->json();
                $stats = [];
                foreach (['pageviews', 'visitors', 'visits', 'bounces', 'totaltime'] as $name) {
                    $value = $json[$name]['value'] ?? $json[$name] ?? null;
                    if (! is_numeric($value)) {
                        throw new \UnexpectedValueException;
                    }
                    $stats[$name] = (int) $value;
                }

                return $stats;
            });
            $rows = Cache::remember($cache.':'.$type, 120, function () use ($client, $base, $params, $type) {
                $json = $client->get($base.'/metrics', $params + ['type' => $type, 'limit' => 25])->throw()->json();
                if (! is_array($json) || ! array_is_list($json)) {
                    throw new \UnexpectedValueException;
                }

                return collect($json)->map(fn ($r) => ['label' => preg_split('/[?#]/', (string) ($r['x'] ?? ''))[0], 'count' => (int) ($r['y'] ?? 0)])->all();
            });

            return ['state' => 'ready', 'stats' => $stats, 'rows' => $rows];
        } catch (RequestException|ConnectionException|\UnexpectedValueException $error) {
            return ['state' => $error instanceof RequestException && in_array($error->response->status(), [401, 403]) ? 'denied' : 'unavailable'];
        }
    }

    private function local(string $type, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $base = DB::table('app_page_views')->whereBetween('created_at', [$from, $to]);
        $stats = (clone $base)->selectRaw('COUNT(*) as pageviews, COUNT(DISTINCT session_key) as visits, COUNT(DISTINCT user_id) as accounts, COUNT(DISTINCT ip) as ips, COUNT(DISTINCT path) as paths, COUNT(DISTINCT hostname) as hosts')->first();
        $column = $type;
        $query = clone $base;
        if ($type === 'entry' || $type === 'exit') {
            $column = 'path';
            $ids = $base->selectRaw($type === 'entry' ? 'MIN(id)' : 'MAX(id)')->groupBy('session_key');
            $query->whereIn('id', $ids);
        }
        if ($type === 'referrer') {
            $rows = $query->select('referrer')->cursor()->countBy(fn ($r) => parse_url($r->referrer ?? '', PHP_URL_HOST) ?: (parse_url($r->referrer ?? '', PHP_URL_PATH) ?: ''))->sortDesc()->take(25)
                ->map(fn ($count, $label) => compact('label', 'count'))->values();
        } else {
            $rows = $query->select($column.' as label')->selectRaw('COUNT(*) as hits, COUNT(DISTINCT session_key) as visits, COUNT(DISTINCT user_id) as accounts, MAX(created_at) as latest, SUM(active_seconds) as active, COUNT(seen_at) as measured')
                ->groupBy($column)->orderByDesc('hits')->orderBy($column)->limit(100)->get()
                ->map(fn ($row) => ['label' => is_bool($row->label) ? (string) (int) $row->label : (string) $row->label, 'count' => (int) $row->hits,
                    'area' => $type === 'ip' ? $this->areas->lookup($row->label) : null,
                    'visits' => (int) $row->visits,
                    'accounts' => (int) $row->accounts,
                    'active' => $row->measured ? (int) $row->active : null,
                    'measured' => (int) $row->measured,
                    'latest' => CarbonImmutable::parse($row->latest)->toIso8601String(),
                ]);
        }

        return ['state' => 'ready', 'stats' => $stats, 'rows' => $rows];
    }
}
