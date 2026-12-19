<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Modules\Notifications\Models\Announcement;
use App\Modules\Notifications\Support\AnnouncementAudience;
use App\Modules\Notifications\Support\AnnouncementHtml;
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
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data  validated request data
     */
    public function create(array $data, int $userId): Announcement
    {
        $payload = $this->prepare($data);

        return Announcement::query()->create([
            ...$payload,
            'created_by' => $userId,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Announcement $announcement, array $data): Announcement
    {
        $announcement->fill($this->prepare($data, $announcement))->save();

        return $announcement->refresh();
    }

    public function delete(Announcement $announcement): void
    {
        $announcement->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepare(array $data, ?Announcement $current = null): array
    {
        $audiences = AnnouncementAudience::normalize(
            isset($data['audiences']) && is_array($data['audiences']) ? $data['audiences'] : $current?->audiences,
            isset($data['audience']) && is_string($data['audience']) ? $data['audience'] : $current?->audience,
        );

        $published = array_key_exists('is_active', $data)
            ? (bool) $data['is_active']
            : (bool) ($current?->is_active ?? true);

        $body = array_key_exists('body', $data) && is_string($data['body'])
            ? AnnouncementHtml::clean($data['body'])
            : (string) ($current?->body ?? '');

        return [
            'title' => $data['title'] ?? $current?->title,
            'body' => $body,
            'audience' => $audiences[0] ?? Announcement::AUDIENCE_ALL,
            'audiences' => $audiences,
            'recipient_count' => AnnouncementAudience::recipientCount($audiences),
            'is_active' => $published,
            'published_at' => $data['published_at'] ?? $current?->published_at ?? now()->toDateTimeString(),
        ];
    }
}
