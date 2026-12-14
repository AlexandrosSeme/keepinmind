<?php

declare(strict_types=1);

namespace App\Modules\Portal\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Members\Models\Member;
use App\Modules\Notifications\Models\InAppNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Member-facing inbox for in-app notifications. */
class PortalNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        $notifications = InAppNotification::query()
            ->where('user_id', $member->user_id)
            ->orderByDesc('created_at')
            ->limit(100)
            ->get()
            ->map(fn (InAppNotification $notification): array => [
                'id' => $notification->id,
                'title' => $notification->title,
                'body' => $notification->body,
                'is_read' => ! $notification->isUnread(),
                'created_at' => $notification->created_at?->toIso8601String(),
            ]);

        return response()->json(['data' => ['notifications' => $notifications]]);
    }

    public function read(Request $request, int $notification): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        $record = InAppNotification::query()
            ->where('id', $notification)
            ->where('user_id', $member->user_id)
            ->firstOrFail();

        $record->forceFill(['read_at' => now()])->save();

        return $this->ok(['id' => $record->id, 'is_read' => true]);
    }

    /** One-click unsubscribe link embedded in every transactional email. */
    public function unsubscribe(int $member): \Illuminate\Http\Response
    {
        $record = Member::query()->findOrFail($member);
        $record->forceFill([
            'email_enabled' => false,
            'email_opted_out_at' => now(),
        ])->save();

        $appName = (string) config('app.name');

        return response(
            '<!doctype html><html><head><meta charset="utf-8"><title>'
            .e($appName).'</title></head><body style="background:#0b0b0d;color:#fff;font-family:Arial,sans-serif;text-align:center;padding:80px 20px">'
            .'<div style="display:inline-block;width:12px;height:34px;background:#d7ff1e;transform:skewX(-18deg);vertical-align:middle;margin-right:12px"></div>'
            .'<h1 style="font-family:Arial Narrow,Impact,sans-serif;text-transform:uppercase;font-style:italic">Unsubscribed</h1>'
            .'<p style="color:#b5b8bf">You will no longer receive email from '.e($appName).'. You can re-enable it in the member portal.</p>'
            .'</body></html>',
            200,
            ['Content-Type' => 'text/html; charset=utf-8'],
        );
    }

    public function readAll(Request $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        InAppNotification::query()
            ->where('user_id', $member->user_id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return $this->ok(['updated' => true]);
    }
}
