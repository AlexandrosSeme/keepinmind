<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Modules\Portal\Models\PortalPushSubscription;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

/**
 * Sends Web Push notifications to the member portal using VAPID.
 * Subscriptions that the push service reports as expired are removed.
 */
final class WebPushSender
{
    public function enabled(): bool
    {
        return filled(config('webpush.public_key')) && filled(config('webpush.private_key'));
    }

    /**
     * @param  array{url?: string, tag?: string}  $options
     */
    public function sendToUser(int $userId, string $title, string $body, array $options = []): void
    {
        if (! $this->enabled()) {
            return;
        }

        $subscriptions = PortalPushSubscription::query()
            ->where('user_id', $userId)
            ->get();

        if ($subscriptions->isEmpty()) {
            return;
        }

        try {
            $webPush = new WebPush([
                'VAPID' => [
                    'subject' => (string) config('webpush.subject'),
                    'publicKey' => (string) config('webpush.public_key'),
                    'privateKey' => (string) config('webpush.private_key'),
                ],
            ]);

            $payload = json_encode([
                'title' => $title,
                'body' => $body,
                'url' => $options['url'] ?? '/portal/home',
                'tag' => $options['tag'] ?? 'melos-notification',
            ], JSON_THROW_ON_ERROR);

            foreach ($subscriptions as $subscription) {
                $webPush->queueNotification(
                    Subscription::create([
                        'endpoint' => $subscription->endpoint,
                        'publicKey' => $subscription->p256dh,
                        'authToken' => $subscription->auth,
                    ]),
                    $payload,
                );
            }

            foreach ($webPush->flush() as $report) {
                if ($report->isSubscriptionExpired()) {
                    PortalPushSubscription::query()
                        ->where('endpoint', $report->getEndpoint())
                        ->delete();
                    continue;
                }

                if (! $report->isSuccess()) {
                    Log::warning('Web push delivery failed', [
                        'endpoint' => $report->getEndpoint(),
                        'reason' => $report->getReason(),
                    ]);
                }
            }
        } catch (Throwable $exception) {
            // Push is best-effort: never break the primary notification path.
            Log::warning('Web push dispatch failed: '.$exception->getMessage());
        }
    }
}
