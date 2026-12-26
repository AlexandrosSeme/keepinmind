<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Analytics\Models\AppPageView;
use App\Modules\Analytics\Requests\StorePageViewRequest;
use App\Modules\Analytics\Services\PageViewService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PageViewController extends Controller
{
    public function __construct(
        private readonly PageViewService $pageViews,
    ) {}

    public function pulse(Request $request): JsonResponse
    {
        $input = $request->validate(['view_id' => 'sometimes|integer|min:1', 'session_key' => 'required|uuid', 'seconds' => 'required|integer|min:1|max:30']);
        $view = AppPageView::query()
            ->where('session_key', $input['session_key'])
            ->when(isset($input['view_id']), fn ($query) => $query->whereKey($input['view_id']))
            ->where('user_id', auth('sanctum')->id())->latest('id')->first();
        if ($view) {
            $elapsed = (int) Carbon::parse($view->seen_at ?? $view->created_at)->diffInSeconds(now());
            if ($elapsed > 0 && $elapsed <= 1800) {
                $view->newQuery()->whereKey($view->id)->where('seen_at', $view->seen_at)
                    ->increment('active_seconds', min($elapsed, $input['seconds']), ['seen_at' => now()]);
            }
        }

        return response()->json(['ok' => true]);
    }

    public function store(StorePageViewRequest $request): JsonResponse
    {
        $view = $this->pageViews->record($request, $request->validated());

        return response()->json(['data' => ['ok' => true, 'view_id' => $view->id]], 201);
    }
}
