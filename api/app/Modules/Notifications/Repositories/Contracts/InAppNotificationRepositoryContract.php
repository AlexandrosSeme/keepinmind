<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Repositories\Contracts;

use App\Core\Shared\Http\QueryParameters;
use App\Modules\Notifications\Models\InAppNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface InAppNotificationRepositoryContract
{
    public function paginateForUser(int $userId, QueryParameters $params): LengthAwarePaginator;

    public function unreadCountForUser(int $userId): int;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): InAppNotification;

    public function markRead(InAppNotification $notification): InAppNotification;

    public function markAllReadForUser(int $userId): int;
}
