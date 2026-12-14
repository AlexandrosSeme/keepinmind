<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Core\Shared\Http\QueryParameters;
use App\Modules\Notifications\Resources\NotificationResource;
use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $params = QueryParameters::fromRequest($request, 'created_at', ['unread']);

        return NotificationResource::collection(
            $this->notifications->paginateForUser($request->user(), $params),
        );
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json(['data' => ['count' => $this->notifications->unreadCount($request->user())]]);
    }

    public function markRead(Request $request, int $notificationId): JsonResponse
    {
        $notification = $this->notifications->markRead($request->user(), $notificationId);

        return $this->ok(new NotificationResource($notification));
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $updated = $this->notifications->markAllRead($request->user());

        return $this->message(sprintf('%d notifications marked as read.', $updated));
    }
}
