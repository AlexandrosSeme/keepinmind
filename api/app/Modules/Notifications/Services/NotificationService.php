<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Core\Mail\BrandedMail;
use App\Core\Shared\Http\QueryParameters;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Members\Models\Member;
use App\Modules\Notifications\Channels\SmsSender;
use App\Modules\Notifications\Models\InAppNotification;
use App\Modules\Notifications\Repositories\Contracts\InAppNotificationRepositoryContract;
use App\Modules\Payments\Models\Payment;
use App\Modules\Memberships\Models\Membership;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Mail;

/**
 * Delivers in-app notifications, transactional emails and SMS. Email uses the
 * configured mailer (log driver in development, SMTP in production); SMS goes
 * through the SmsSender implementation bound for the configured driver.
 */
class NotificationService
{
    public function __construct(
        private readonly InAppNotificationRepositoryContract $notifications,
        private readonly SmsSender $sms,
        private readonly SettingsService $settings,
        private readonly WebPushSender $webPush,
    ) {}

    public function paginateForUser(User $user, QueryParameters $params): LengthAwarePaginator
    {
        return $this->notifications->paginateForUser((int) $user->id, $params);
    }

    public function unreadCount(User $user): int
    {
        return $this->notifications->unreadCountForUser((int) $user->id);
    }

    /**
     * @param  array<string, mixed>|null  $data
     */
    public function notifyUser(User $user, string $type, string $title, string $body, ?array $data = null): InAppNotification
    {
        $notification = $this->notifications->create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data' => $data,
        ]);

        // Best-effort mirror to the member's PWA; failures are logged by
        // WebPushSender and never break the in-app notification path.
        $this->webPush->sendToUser((int) $user->id, $title, $body, [
            'tag' => 'melos-'.$type,
        ]);

        return $notification;
    }

    /**
     * @param  array<string>  $roleSlugs
     * @param  array<string, mixed>|null  $data
     */
    public function notifyRoles(array $roleSlugs, string $type, string $title, string $body, ?array $data = null): void
    {
        User::query()
            ->whereHas('role', fn ($query) => $query->whereIn('slug', $roleSlugs))
            ->where('is_active', true)
            ->get()
            ->each(fn (User $user) => $this->notifyUser($user, $type, $title, $body, $data));
    }

    public function markRead(User $user, int $notificationId): InAppNotification
    {
        $notification = InAppNotification::query()
            ->where('user_id', $user->id)
            ->whereKey($notificationId)
            ->firstOrFail();

        return $this->notifications->markRead($notification);
    }

    public function markAllRead(User $user): int
    {
        return $this->notifications->markAllReadForUser((int) $user->id);
    }

    private function memberWantsEmail(?Member $member): bool
    {
        return $member !== null
            && $this->settings->getBool('notifications.email_enabled')
            && (bool) $member->email_enabled
            && $member->email_opted_out_at === null
            && $member->email !== null;
    }

    /**
     * Welcome email to a newly registered member (log driver in development).
     */
    public function sendMemberWelcomeEmail(Member $member): void
    {
        if (! $this->memberWantsEmail($member)) {
            return;
        }

        $member->loadMissing('user');

        if ($member->email === null) {
            return;
        }

        $appName = (string) config('app.name');

        Mail::html(
            BrandedMail::html(
                'Welcome to the gym',
                [
                    sprintf('Hi %s, welcome to %s!', $member->first_name, $appName),
                    sprintf(
                        'Your member code is %s. Present it at the front desk or use your QR code to check in.',
                        $member->code,
                    ),
                    'See you at the gym!',
                ],
                kicker: 'Welcome',
                unsubscribeUrl: \Illuminate\Support\Facades\URL::signedRoute('api.portal.unsubscribe', ['member' => $member->id]),
            ),
            function ($message) use ($member, $appName): void {
                $message->to($member->email)->subject('Welcome to '.$appName);
            },
        );
    }

    public function sendPaymentReceiptEmail(Payment $payment): void
    {
        if (! $this->settings->getBool('notifications.payment_receipt')) {
            return;
        }

        $member = $payment->member;
        $member?->loadMissing('user');

        if (! $this->memberWantsEmail($member)) {
            return;
        }

        if ($member?->email === null) {
            return;
        }

        $direction = $payment->type->value === 'refund' ? 'Refund' : 'Payment receipt';
        $appName = (string) config('app.name');

        Mail::html(
            BrandedMail::html(
                $direction,
                [
                    sprintf('Member: %s', $member->first_name.' '.$member->last_name),
                    sprintf('Amount: €%s', number_format($payment->amount_cents / 100, 2)),
                    sprintf('Method: %s', $payment->method->value),
                    sprintf('Date: %s', $payment->paid_at->format('Y-m-d H:i')),
                    sprintf('Reference: %s', $payment->reference ?? '—'),
                ],
                kicker: 'Finance',
                unsubscribeUrl: \Illuminate\Support\Facades\URL::signedRoute('api.portal.unsubscribe', ['member' => $member->id]),
                alert: $payment->type->value === 'refund',
            ),
            function ($message) use ($member, $direction, $appName): void {
                $message->to($member->email)->subject($appName.' — '.$direction);
            },
        );
    }

    public function sendMembershipExpiryEmail(Membership $membership): void
    {
        if (! $this->settings->getBool('notifications.membership_expiring')) {
            return;
        }

        $member = $membership->member;
        $member?->loadMissing('user');

        if (! $this->memberWantsEmail($member)) {
            return;
        }

        if ($member?->email === null) {
            return;
        }

        $appName = (string) config('app.name');

        Mail::html(
            BrandedMail::html(
                'Your membership expires soon',
                [
                    sprintf('Hi %s,', $member->first_name),
                    sprintf(
                        'Your %s membership expires on %s.',
                        $membership->plan?->name ?? 'membership',
                        $membership->ends_at->toDateString(),
                    ),
                    'Renew at the front desk to keep training without interruption.',
                    $appName,
                ],
                action: [
                    'url' => rtrim((string) config('app.frontend_url'), '/').'/portal/home',
                    'label' => 'View membership',
                ],
                kicker: 'Membership',
                alert: true,
                unsubscribeUrl: \Illuminate\Support\Facades\URL::signedRoute('api.portal.unsubscribe', ['member' => $member->id]),
            ),
            function ($message) use ($member): void {
                $message->to($member->email)->subject('Your membership expires soon');
            },
        );
    }

    public function sendMembershipExpirySms(Membership $membership): void
    {
        if (! $this->settings->getBool('notifications.membership_expiring')) {
            return;
        }

        if (! $this->settings->getBool('notifications.sms_enabled')) {
            return;
        }

        $member = $membership->member;
        $member?->loadMissing('user');

        if ($member?->phone === null) {
            return;
        }

        $this->sms->send(
            $member->phone,
            sprintf(
                '%s: your membership expires on %s. Renew soon!',
                (string) config('app.name'),
                $membership->ends_at->toDateString(),
            ),
        );
    }
}
