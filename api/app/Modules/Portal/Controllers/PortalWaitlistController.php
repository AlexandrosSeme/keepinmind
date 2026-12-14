<?php

declare(strict_types=1);

namespace App\Modules\Portal\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Members\Models\Member;
use App\Modules\Portal\Models\ClassWaitlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Self-service class waitlist for the member portal. */
class PortalWaitlistController extends Controller
{
    public function store(Request $request, int $class): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        $request->validate([
            'class' => ['sometimes', 'integer', 'exists:class_sessions,id'],
        ]);

        ClassWaitlist::query()->firstOrCreate([
            'member_id' => $member->id,
            'class_session_id' => $class,
        ]);

        return $this->created(['on_waitlist' => true]);
    }

    public function destroy(Request $request, int $class): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        ClassWaitlist::query()
            ->where('member_id', $member->id)
            ->where('class_session_id', $class)
            ->delete();

        return $this->ok(['on_waitlist' => false]);
    }
}
