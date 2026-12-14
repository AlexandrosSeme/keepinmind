<?php

declare(strict_types=1);

namespace App\Modules\Classes\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Classes\Models\ClassSession;
use App\Modules\Classes\Requests\StoreClassSessionRequest;
use App\Modules\Classes\Requests\UpdateClassSessionRequest;
use App\Modules\Classes\Resources\ClassSessionResource;
use App\Modules\Classes\Services\ClassScheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ClassSessionController extends Controller
{
    public function __construct(
        private readonly ClassScheduleService $schedule,
    ) {}

    /**
     * Calendar feed: sessions between from/to dates (defaults to this week).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $from = $request->date('from')?->toDateString() ?? today()->startOfWeek()->toDateString();
        $to = $request->date('to')?->toDateString() ?? today()->endOfWeek()->toDateString();

        return ClassSessionResource::collection($this->schedule->between($from, $to));
    }

    public function store(StoreClassSessionRequest $request): JsonResponse
    {
        $session = $this->schedule->create($request->validated(), (int) $request->user()->id);

        return $this->created(new ClassSessionResource($session->loadMissing(['classType', 'trainer'])));
    }

    public function show(ClassSession $session): JsonResponse
    {
        return $this->ok(new ClassSessionResource($session->loadMissing(['classType', 'trainer', 'bookings.member.user'])));
    }

    public function update(UpdateClassSessionRequest $request, ClassSession $session): JsonResponse
    {
        $session = $this->schedule->update($session, $request->validated());

        return $this->ok(new ClassSessionResource($session->loadMissing(['classType', 'trainer', 'bookings.member.user'])));
    }

    public function cancel(Request $request, ClassSession $session): JsonResponse
    {
        $session = $this->schedule->cancel($session);

        return $this->ok(new ClassSessionResource($session->loadMissing(['classType', 'trainer', 'bookings.member.user'])));
    }
}
