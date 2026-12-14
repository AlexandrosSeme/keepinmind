<?php

declare(strict_types=1);

namespace App\Modules\Members\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Raised when a photo is requested for a member that has none (404).
 */
final class PhotoNotFoundException extends Exception
{
    public function __construct()
    {
        parent::__construct('This member has no photo.');
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => 'photo_not_found',
        ], Response::HTTP_NOT_FOUND);
    }
}
