<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Listeners;

use App\Core\Mail\BrandedMail;
use App\Modules\Classes\Events\SessionCancelled;
use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

/**
 * Notifies every member with an active booking when a session is cancelled.
 */
class NotifyBookedMembersOfCancellation implements ShouldQueue
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function handle(SessionCancelled $event): void
    {
        $event->session->bookings
            ->filter(fn ($booking) => $booking->status->value === 'booked')
            ->each(function ($booking): void {
                $member = $booking->member;

                if ($member?->user !== null) {
                    $this->notifications->notifyUser(
                        $member->user,
                        'class_cancellation',
                        'Session cancelled',
                        sprintf(
                            'The %s session on %s has been cancelled.',
                            $event->session->classType?->name ?? 'class',
                            $event->session->starts_at->format('l j M, H:i'),
                        ),
                    );
                }

                if ($member?->email === null || ! $member->email_enabled || $member->email_opted_out_at !== null) {
                    return;
                }

                Mail::html(
                    BrandedMail::html(
                        'Session cancelled',
                        [
                            sprintf('Hi %s,', $member->first_name),
                            sprintf(
                                'Unfortunately the %s session on %s has been cancelled.',
                                $event->session->classType?->name ?? 'class',
                                $event->session->starts_at->format('l j M, H:i'),
                            ),
                            'You can book another session at the front desk or via the app.',
                            'Sorry for the inconvenience,',
                            (string) config('app.name'),
                        ],
                        action: [
                            'url' => rtrim((string) config('app.frontend_url'), '/').'/portal/schedule',
                            'label' => 'Browse schedule',
                        ],
                        kicker: 'Classes',
                        alert: true,
                        unsubscribeUrl: \Illuminate\Support\Facades\URL::signedRoute('api.portal.unsubscribe', ['member' => $member->id]),
                    ),
                    function ($message) use ($member): void {
                        $message->to($member->email)->subject('Your class session was cancelled');
                    },
                );
            });
    }
}
