<?php

declare(strict_types=1);

namespace App\Core\Shared\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Routing\Controller as BaseController;

/**
 * Base API controller. Controllers stay thin: they map HTTP to application
 * services and return API Resources — never business logic.
 */
abstract class Controller extends BaseController
{
    use AuthorizesRequests;
    use ValidatesRequests;

    protected function ok(JsonResource $resource): JsonResponse
    {
        return $resource->response()->setStatusCode(200);
    }

    protected function created(JsonResource $resource): JsonResponse
    {
        return $resource->response()->setStatusCode(201);
    }

    protected function noContent(): JsonResponse
    {
        return response()->json(status: 204);
    }

    protected function message(string $message, int $status = 200): JsonResponse
    {
        return response()->json(['message' => $message], $status);
    }
}
