<?php

namespace App\Modules\Analytics\Services;

use App\Modules\Attendance\Models\EntranceLog;
use App\Modules\Identity\Models\User;
use App\Modules\Members\Models\Member;
use App\Modules\Portal\Models\PortalDevice;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class Insights
{
    public static function operator(): bool
    {
        return auth()->id() && in_array((string) auth()->id(), config('analytics.operators'), true);
    }

    private function summary($from, $to): array
    {
        $base = DB::table('app_page_views')->whereBetween('created_at', [$from, $to]);
        $sessions = (clone $base)->groupBy('session_key')->selectRaw('session_key, COUNT(*) as hits, SUM(active_seconds) as active, MIN(created_at) as first_at, MAX(COALESCE(seen_at,created_at)) as last_at');
        $count = $hits = $seconds = $active = 0;
        foreach ($sessions->cursor() as $session) {
            $count++;
            $hits += $session->hits;
            $seconds += strtotime($session->last_at) - strtotime($session->first_at);
            $active += $session->active;
        }
        $users = (clone $base)->whereNotNull('user_id')->distinct()->pluck('user_id');
        $returning = DB::table('app_page_views')->where('created_at', '<', $from)->whereIntegerInRaw('user_id', $users)->distinct()->count('user_id');

        return [
            'sessions' => $count, 'views' => $hits, 'people' => $users->count(), 'returning' => $returning,
            'new' => $users->count() - $returning, 'per_session' => $count ? round($hits / $count, 1) : 0,
            'duration' => $count ? round($seconds / $count) : 0, 'active' => $count ? round($active / $count) : 0,
        ];
    }

    public function report(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $heat = [];
        foreach (['app_page_views' => 'created_at', 'visits' => 'checked_in_at'] as $table => $field) {
            $grid = array_fill(0, 7, array_fill(0, 8, 0));
            foreach (DB::table($table)->whereBetween($field, [$from, $to])->select($field)->cursor() as $row) {
                $at = CarbonImmutable::parse($row->$field)->setTimezone(config('analytics.timezone'));
                $grid[$at->dayOfWeekIso - 1][intdiv($at->hour, 3)]++;
            }
            $heat[$table] = $grid;
        }
        $previousEnd = $from->subSecond();
        $previousStart = $from->subSeconds((int) $from->diffInSeconds($to) + 1);
        $events = DB::table('analytics_events')->whereBetween('created_at', [$from, $to])->whereNotNull('action')->whereBetween('status', [200, 299])
            ->selectRaw('action, count(*) as total')->groupBy('action')->orderByDesc('total')->pluck('total', 'action');

        return [
            'current' => $this->summary($from, $to), 'previous' => $this->summary($previousStart, $previousEnd),
            'heat' => $heat, 'zone' => config('analytics.timezone'), 'events' => $events,

        ];
    }

    public function members(): array
    {
        $usage = DB::table('app_page_views')->whereNotNull('member_id')->groupBy('member_id')
            ->selectRaw('member_id, MAX(COALESCE(seen_at,created_at)) as last_at')->get()->keyBy('member_id');
        $installed = DB::table('app_page_views')->where('standalone', true)->whereNotNull('member_id')->distinct()->pluck('member_id')->flip();
        $groups = array_fill_keys(['day', 'week', 'away15', 'away30', 'never', 'noVisits', 'installed', 'browser', 'noLogin'], []);
        $today = now(config('analytics.timezone'))->startOfDay()->utc();
        $members = Member::query()->withMax('visits', 'checked_in_at')->with(['currentMembership', 'user:id,last_sign_in_at'])->lazyById();
        foreach ($members as $member) {
            $id = $member->id;
            $last = $usage->get($id)?->last_at;
            $item = ['id' => $id, 'name' => trim($member->first_name.' '.$member->last_name)];
            if (! $member->user?->last_sign_in_at) {
                $groups['noLogin'][] = $item;
            }
            if (! $last) {
                $groups['never'][] = $item;
            } else {
                $groups[$installed->has($id) ? 'installed' : 'browser'][] = $item;
                $date = CarbonImmutable::parse($last);
                if ($date >= $today) {
                    $groups['day'][] = $item;
                }
                if ($date >= now()->subDays(7)) {
                    $groups['week'][] = $item;
                }
                if ($date < now()->subDays(15)) {
                    $groups['away15'][] = $item;
                }
                if ($date < now()->subDays(30)) {
                    $groups['away30'][] = $item;
                }
            }
            $plan = $member->currentMembership;
            if ($plan?->status?->value === 'active' && $plan->starts_at <= now() && $plan->ends_at?->endOfDay() >= now()
                && (! $member->visits_max_checked_in_at || CarbonImmutable::parse($member->visits_max_checked_in_at) < now()->subDays(30))) {
                $groups['noVisits'][] = $item;
            }
        }

        return $groups;
    }

    public function security(User $admin): array
    {
        $operator = self::operator();
        $requests = DB::table('analytics_events')->where('created_at', '>=', now()->subDay());
        $auth = (clone $requests)->where('action', 'login');
        $tokens = PersonalAccessToken::query()->where('tokenable_type', $admin->getMorphClass())
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->when(config('sanctum.expiration'), fn ($q, $minutes) => $q->where('created_at', '>', now()->subMinutes((int) $minutes)))
            ->with('tokenable.role', 'tokenable.member', 'tokenable.staffMember')->orderByDesc('last_used_at')->get()
            ->filter(fn ($token) => $token->tokenable && ($operator || $token->tokenable->isMember()))
            ->map(fn ($token) => [
                'id' => $token->id, 'name' => $token->tokenable->name ?: $token->tokenable->email,
                'device' => $token->name, 'last' => $token->last_used_at ?? $token->created_at, 'self' => $token->id === $admin->currentAccessToken()?->id,
            ])->values();

        return [
            'operator' => $operator, 'tokens' => $tokens,
            'counts' => [
                'success' => (clone $auth)->whereBetween('status', [200, 299])->count(),
                'failed' => (clone $auth)->where('status', '>=', 400)->count(),
                'rejected' => EntranceLog::where('created_at', '>=', now()->subDay())->where('validation_status', 'invalid')->count(),
                'locked' => User::where('portal_pin_locked_until', '>', now())->count(),
                'cards' => Member::whereIn('card_status', ['lost', 'cancelled'])->count(),
                'pending' => PortalDevice::where('status', 'pending')->count(),
            ],
            'system' => $operator ? [
                'requests' => (clone $requests)->count(),
                'failed' => (clone $requests)->where('status', '>=', 400)->count(),
                'api' => app()->version(),
                'database' => DB::connection()->getDriverName(),
                'errors' => (clone $requests)->where('status', '>=', 500)->count(),
                'ms' => round((clone $requests)->avg('ms') ?? 0),
                'mail' => config('mail.default'),
            ] : null,
        ];
    }
}
