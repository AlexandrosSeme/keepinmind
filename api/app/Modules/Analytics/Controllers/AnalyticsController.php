<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Analytics\Services\AnalyticsQueryService;
use App\Modules\Identity\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

    public function sessions(Request $request): JsonResponse
    {
        $this->assertAdmin($request);

        $kind = $request->string('kind')->toString();
        $search = trim($request->string('search')->toString());

        return response()->json($this->analytics->sessions(
            $this->period($request),
            in_array($kind, ['staff', 'member', 'guest'], true) ? $kind : null,
            $search !== '' ? $search : null,
            max(1, $request->integer('page', 1)),
            min(100, max(10, $request->integer('per_page', 25))),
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

    private function period(Request $request): string
    {
        $period = $request->string('period')->toString();

        return in_array($period, ['today', '7d', '30d'], true) ? $period : 'today';
    }

    private function assertAdmin(Request $request): void
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->isAdmin()) {
            abort(403, 'This action is unauthorized.');
        }
    }
}
