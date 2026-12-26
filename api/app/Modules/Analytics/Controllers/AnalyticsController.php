<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Analytics\Services\ActivityFeed;
use App\Modules\Analytics\Services\AnalyticsQueryService;
use App\Modules\Analytics\Services\Insights;
use App\Modules\Analytics\Services\TrafficReport;
use App\Modules\Identity\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class AnalyticsController extends Controller
{
    public function __construct(
        private readonly AnalyticsQueryService $analytics,
    ) {}

    public function overview(Request $request): JsonResponse
    {
        $this->assertAdmin($request);

        return response()->json([
            'data' => $this->analytics->overview($this->period($request)),
        ]);
    }

    public function activity(Request $request, ActivityFeed $feed): JsonResponse
    {
        $this->assertAdmin($request);
        $input = $request->validate(['sort' => 'sometimes|in:activity,visit,area,ip,browser,device,time', 'dir' => 'sometimes|in:asc,desc', 'kind' => 'nullable|in:all,views,events', 'page' => 'nullable|integer|min:1', 'search' => 'nullable|string|max:120']);

        return response()->json($feed->read($input, ...$this->analytics->range($this->period($request))))
            ->header('Cache-Control', 'private, no-store');
    }

    public function sessions(Request $request): JsonResponse
    {
        $this->assertAdmin($request);

        $request->validate(['sort' => 'sometimes|in:name,role,device,os,browser,ip,path,views,time', 'dir' => 'sometimes|in:asc,desc']);
        $kind = $request->string('kind')->toString();
        $search = trim($request->string('search')->toString());

        return response()->json($this->analytics->sessions(
            $this->period($request),
            in_array($kind, ['staff', 'member', 'guest'], true) ? $kind : null,
            $search !== '' ? $search : null,
            max(1, $request->integer('page', 1)),
            min(100, max(10, $request->integer('per_page', 25))),
            $request->input('sort', 'time'), $request->input('dir', 'desc'),
        ));
    }

    public function show(Request $request, string $sessionKey): JsonResponse
    {
        $this->assertAdmin($request);

        $session = $this->analytics->session($sessionKey);

        if ($session === null) {
            return response()->json(['message' => 'Resource not found.', 'code' => 'not_found'], 404);
        }

        return response()->json(['data' => $session]);
    }

    public function traffic(Request $request, TrafficReport $report): JsonResponse
    {
        $this->assertAdmin($request);

        return response()->json($report->read(
            $request->string('host', 'local')->toString(),
            $request->string('type', 'path')->toString(),
            ...$this->analytics->range($this->period($request))
        ))->header('Cache-Control', 'private, no-store');
    }

    public function insights(Request $request, Insights $insights): JsonResponse
    {
        $this->assertAdmin($request);

        return response()->json($insights->report(...$this->analytics->range($this->period($request))));
    }

    public function members(Request $request, Insights $insights): JsonResponse
    {
        $this->assertAdmin($request);

        return response()->json(['members' => $insights->members()]);
    }

    public function security(Request $request, Insights $insights): JsonResponse
    {
        $this->assertAdmin($request);

        return response()->json($insights->security($request->user()));
    }

    public function revoke(Request $request, int $id): JsonResponse
    {
        $this->assertAdmin($request);
        $token = PersonalAccessToken::query()->where('tokenable_type', (new User)->getMorphClass())->findOrFail($id);
        abort_if($token->id === $request->user()->currentAccessToken()?->id, 409);
        abort_unless($token->tokenable instanceof User && $token->tokenable->isMember() || Insights::operator(), 403);
        $token->delete();

        return response()->json(['revoked' => true]);
    }

    private function period(Request $request): string
    {
        $period = $request->string('period')->toString();

        if (str_contains($period, ':')) {
            [$start, $end] = explode(':', $period, 2);
            validator(compact('start', 'end'), [
                'start' => 'date_format:Y-m-d',
                'end' => 'date_format:Y-m-d|after_or_equal:start',
            ])->validate();
            abort_if(Carbon::parse($start)->diffInDays($end) > 366 || $start > now(config('analytics.timezone'))->toDateString(), 422);

            return $period;
        }

        return in_array($period, ['today', 'yesterday', '7d', '30d', '12m', 'live'], true) ? $period : 'today';
    }

    private function assertAdmin(Request $request): void
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->isAdmin()) {
            abort(403, 'This action is unauthorized.');
        }
    }
}
