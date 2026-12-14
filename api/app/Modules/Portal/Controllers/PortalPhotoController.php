<?php

declare(strict_types=1);

namespace App\Modules\Portal\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Members\Models\Member;
use App\Modules\Members\Requests\StorePhotoRequest;
use App\Modules\Members\Services\MemberPhotoService;
use App\Modules\Portal\Resources\PortalMemberResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Self-service member photo: a member can upload or remove their own photo
 * from the portal. The endpoints operate strictly on the authenticated
 * member — no other member's photo is ever reachable.
 */
class PortalPhotoController extends Controller
{
    public function __construct(
        private readonly MemberPhotoService $photos,
    ) {}

    public function store(StorePhotoRequest $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        $member = $this->photos->store($member, $request->file('photo'));

        return response()->json([
            'data' => (new PortalMemberResource($member->loadMissing('currentMembership.plan')))->resolve(),
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        $member = $this->photos->delete($member);

        return response()->json([
            'data' => (new PortalMemberResource($member->loadMissing('currentMembership.plan')))->resolve(),
        ]);
    }

    /**
     * Stream the member's own photo (binary response).
     */
    public function show(Request $request): Response
    {
        /** @var Member $member */
        $member = $request->user();

        $photo = $this->photos->read($member);

        return response($photo['content'], 200, [
            'Content-Type' => $photo['mime'],
            'Content-Length' => strlen($photo['content']),
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
