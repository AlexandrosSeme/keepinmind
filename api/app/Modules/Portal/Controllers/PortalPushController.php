<?php

declare(strict_types=1);

namespace App\Modules\Portal\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Members\Models\Member;
use App\Modules\Portal\Models\PortalPushSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Stores the member's web-push subscriptions for this device. */
class PortalPushController extends Controller
{
    public function subscribe(Request $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        $data = $request->validate([
            'subscription.endpoint' => ['required', 'string', 'max:512'],
            'subscription.keys.p256dh' => ['required', 'string', 'max:255'],
            'subscription.keys.auth' => ['required', 'string', 'max:255'],
        ]);

        PortalPushSubscription::query()->updateOrCreate(
            ['endpoint' => $data['subscription']['endpoint']],
            [
                'user_id' => $member->user_id,
                'p256dh' => $data['subscription']['keys']['p256dh'],
                'auth' => $data['subscription']['keys']['auth'],
            ],
        );

        return $this->ok(['subscribed' => true]);
    }

    public function destroy(Request $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        PortalPushSubscription::query()
            ->where('user_id', $member->user_id)
            ->delete();

        return $this->ok(['subscribed' => false]);
    }
}
