<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Repositories\Eloquent;

use App\Core\Shared\Http\QueryParameters;
use App\Modules\Notifications\Models\InAppNotification;
use App\Modules\Notifications\Repositories\Contracts\InAppNotificationRepositoryContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class InAppNotificationRepository implements InAppNotificationRepositoryContract
{
    public function paginateForUser(int $userId, QueryParameters $params): LengthAwarePaginator
    {
        return InAppNotification::query()
            ->where('user_id', $userId)
            ->when($params->hasFilter('unread') && $params->filter('unread') === '1', fn ($query) => $query->unread())
            ->when($params->search !== null, function ($query) use ($params) {
                $term = '%'.$params->search.'%';
                $query->where(fn ($q) => $q
                    ->where('title', 'like', $term)
                    ->orWhere('body', 'like', $term));
            })
            ->orderBy('created_at', $params->direction === 'asc' ? 'asc' : 'desc')
            ->paginate($params->perPage, page: $params->page);
    }

    public function unreadCountForUser(int $userId): int
    {
        return InAppNotification::query()->where('user_id', $userId)->unread()->count();
    }

    public function create(array $attributes): InAppNotification
    {
        return InAppNotification::query()->create($attributes);
    }

    public function markRead(InAppNotification $notification): InAppNotification
    {
        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        return $notification->refresh();
    }

    public function markAllReadForUser(int $userId): int
    {
        return InAppNotification::query()
            ->where('user_id', $userId)
            ->unread()
            ->update(['read_at' => now()]);
    }
}
