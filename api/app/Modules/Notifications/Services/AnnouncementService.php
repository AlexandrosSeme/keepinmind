<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Modules\Notifications\Models\Announcement;
use Illuminate\Support\Collection;

class AnnouncementService
{
    /**
     * @return Collection<int, Announcement>
     */
    public function list(bool $includeInactive = false, ?string $audience = null): Collection
    {
        return Announcement::query()
            ->when(! $includeInactive, fn ($query) => $query->where('is_active', true))
            ->when($audience !== null, fn ($query) => $query->where('audience', $audience))
            ->orderByDesc('published_at')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data  validated request data
     */
    public function create(array $data, int $userId): Announcement
    {
        return Announcement::query()->create([
            ...$data,
            'published_at' => $data['published_at'] ?? now()->toDateTimeString(),
            'created_by' => $userId,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Announcement $announcement, array $data): Announcement
    {
        $announcement->fill($data)->save();

        return $announcement->refresh();
    }

    public function delete(Announcement $announcement): void
    {
        $announcement->delete();
    }
}
