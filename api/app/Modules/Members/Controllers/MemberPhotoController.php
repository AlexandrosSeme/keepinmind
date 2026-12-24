<?php

declare(strict_types=1);

namespace App\Modules\Members\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Members\Models\Member;
use App\Modules\Members\Requests\StorePhotoRequest;
use App\Modules\Members\Resources\MemberResource;
use App\Modules\Members\Services\MemberPhotoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Staff-facing member photo endpoints. Photos are uploaded from the
 * dashboard (reception) and stream back only to authenticated staff —
 * never as public static files.
 */
class MemberPhotoController extends Controller
{
    public function __construct(
        private readonly MemberPhotoService $photos,
    ) {}

    public function store(StorePhotoRequest $request, Member $member): JsonResponse
    {
        try {
            $member = $this->photos->store($member, $request->file('photo'));
        } catch (\InvalidArgumentException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'code' => 'photo_invalid',
            ], 422);
        }

        return $this->ok(new MemberResource($member->loadMissing('currentMembership.plan')));
    }

    public function destroy(Request $request, Member $member): JsonResponse
    {
        $member = $this->photos->delete($member);

        return $this->ok(new MemberResource($member->loadMissing('currentMembership.plan')));
    }

    /**
     * Stream the member's photo (binary response).
     */
    public function show(Request $request, Member $member): Response
    {
        $photo = $this->photos->read($member);

        return response($photo['content'], 200, [
            'Content-Type' => $photo['mime'],
            'Content-Length' => strlen($photo['content']),
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
