<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Listeners;

use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Payments\Events\PaymentRecorded;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Emails the payment receipt to the member (when an email is on file).
 */
class SendPaymentReceipt implements ShouldQueue
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function handle(PaymentRecorded $event): void
    {
        $this->notifications->sendPaymentReceiptEmail($event->payment->loadMissing('member.user'));
    }
}
