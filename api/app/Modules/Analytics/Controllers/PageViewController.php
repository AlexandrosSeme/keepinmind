<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Analytics\Requests\StorePageViewRequest;
use App\Modules\Analytics\Services\PageViewService;
use Illuminate\Http\JsonResponse;

class PageViewController extends Controller
{
    public function __construct(
        private readonly PageViewService $pageViews,
    ) {}

    public function store(StorePageViewRequest $request): JsonResponse
    {
        $this->pageViews->record($request, $request->validated());

        return response()->json(['data' => ['ok' => true]], 201);
    }
}
