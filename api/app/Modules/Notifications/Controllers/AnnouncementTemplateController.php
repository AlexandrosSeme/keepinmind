<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Notifications\Models\AnnouncementTemplate;
use App\Modules\Notifications\Requests\StoreAnnouncementTemplateRequest;
use App\Modules\Notifications\Resources\AnnouncementTemplateResource;
use App\Modules\Notifications\Support\AnnouncementAudience;
use App\Modules\Notifications\Support\AnnouncementHtml;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AnnouncementTemplateController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless((bool) $request->user()?->hasPermission('announcements.view'), 403);

        return AnnouncementTemplateResource::collection(
            AnnouncementTemplate::query()->orderBy('name')->get(),
        );
    }

    public function store(StoreAnnouncementTemplateRequest $request): JsonResponse
    {
        $data = $request->validated();
        $template = AnnouncementTemplate::query()->create([
            'name' => $data['name'],
            'title' => $data['title'],
            'body' => AnnouncementHtml::clean($data['body']),
            'audiences' => AnnouncementAudience::normalize($data['audiences'] ?? null),
            'created_by' => $request->user()->id,
        ]);

        return $this->created(new AnnouncementTemplateResource($template));
    }

    public function update(StoreAnnouncementTemplateRequest $request, AnnouncementTemplate $announcementTemplate): JsonResponse
    {
        $data = $request->validated();
        $announcementTemplate->fill([
            'name' => $data['name'],
            'title' => $data['title'],
            'body' => AnnouncementHtml::clean($data['body']),
            'audiences' => AnnouncementAudience::normalize($data['audiences'] ?? null),
        ])->save();

        return $this->ok(new AnnouncementTemplateResource($announcementTemplate->refresh()));
    }

    public function destroy(Request $request, AnnouncementTemplate $announcementTemplate): JsonResponse
    {
        abort_unless((bool) $request->user()?->hasPermission('announcements.manage'), 403);
        $announcementTemplate->delete();

        return $this->noContent();
    }
}
