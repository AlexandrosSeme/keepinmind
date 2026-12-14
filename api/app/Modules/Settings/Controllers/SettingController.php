<?php

declare(strict_types=1);

namespace App\Modules\Settings\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Settings\Requests\UpdateSettingsRequest;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function __construct(
        private readonly SettingsService $settings,
    ) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->settings->grouped((bool) $request->user()?->isAdmin())]);
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $this->settings->update($request->validatedSettings());

        return response()->json(['data' => $this->settings->grouped((bool) $request->user()?->isAdmin())]);
    }
}
