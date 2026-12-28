<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Notifications\Models\Announcement;
use App\Modules\Notifications\Requests\StoreAnnouncementRequest;
use App\Modules\Notifications\Requests\UpdateAnnouncementRequest;
use App\Modules\Notifications\Resources\AnnouncementResource;
use App\Modules\Notifications\Services\AnnouncementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AnnouncementController extends Controller
{
    public function __construct(
        private readonly AnnouncementService $announcements,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $includeInactive = $request->boolean('include_inactive') && $request->user()?->hasPermission('announcements.manage');

        return AnnouncementResource::collection(
            $this->announcements->list($includeInactive, $request->string('audience')->toString() ?: null)->loadMissing($this->authorRelations()),
        );
    }

    public function store(StoreAnnouncementRequest $request): JsonResponse
    {
        $announcement = $this->announcements->create($this->normalized($request->validated()), (int) $request->user()->id);

        return $this->created(new AnnouncementResource($announcement->loadMissing($this->authorRelations())));
    }

    public function update(UpdateAnnouncementRequest $request, Announcement $announcement): JsonResponse
    {
        $announcement = $this->announcements->update($announcement, $this->normalized($request->validated()));

        return $this->ok(new AnnouncementResource($announcement->loadMissing($this->authorRelations())));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalized(array $data): array
    {
        if (array_key_exists('published', $data)) {
            $data['is_active'] = (bool) $data['published'];
            unset($data['published']);
        }

        return $data;
    }

    /** @return list<string> */
    private function authorRelations(): array
    {
        return ['author.role', 'author.staffMember', 'author.member'];
    }

    public function destroy(Request $request, Announcement $announcement): JsonResponse
    {
        abort_unless((bool) $request->user()?->hasPermission('announcements.manage'), 403);
        $this->announcements->delete($announcement);

        return $this->noContent();
    }
}
