<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Dashboard\Queries\DashboardStatsQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardStatsQuery $stats,
    ) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->stats->get()]);
    }
}
