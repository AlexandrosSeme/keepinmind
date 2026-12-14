<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Listeners;

use App\Core\Mail\BrandedMail;
use App\Modules\Classes\Events\MemberBookedSession;
use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendBookingConfirmation implements ShouldQueue
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function handle(MemberBookedSession $event): void
    {
        // Booking confirmations are delivered by email; the channel is
        // exercised through the mailer (log driver in development).
        $member = $event->booking->member;

        if ($member?->user !== null) {
            $className = $event->session->classType?->name ?? 'class';
            $this->notifications->notifyUser(
                $member->user,
                'booking',
                'Booking confirmed',
                sprintf('You are booked for %s on %s.', $className, $event->session->starts_at->format('l j M, H:i')),
            );
        }

        if ($member?->email === null || ! $member->email_enabled || $member->email_opted_out_at !== null) {
            return;
        }

        \Illuminate\Support\Facades\Mail::html(
            BrandedMail::html(
                'Booking confirmed',
                [
                    sprintf('Hi %s,', $member->first_name),
                    sprintf(
                        'You are booked for %s on %s.',
                        $event->session->classType?->name ?? 'class',
                        $event->session->starts_at->format('l j M, H:i'),
                    ),
                    'See you there!',
                    (string) config('app.name'),
                ],
                action: [
                    'url' => rtrim((string) config('app.frontend_url'), '/').'/portal/bookings',
                    'label' => 'View bookings',
                ],
                kicker: 'Classes',
                unsubscribeUrl: \Illuminate\Support\Facades\URL::signedRoute('api.portal.unsubscribe', ['member' => $member->id]),
            ),
            function ($message) use ($member): void {
                $message->to($member->email)->subject('Your class booking is confirmed');
            },
        );
    }
}
