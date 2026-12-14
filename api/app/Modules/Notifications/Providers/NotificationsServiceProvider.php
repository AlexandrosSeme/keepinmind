<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Providers;

use App\Modules\Classes\Events\MemberBookedSession;
use App\Modules\Classes\Events\SessionCancelled;
use App\Modules\Memberships\Events\MembershipExpired;
use App\Modules\Memberships\Events\MembershipPurchased;
use App\Modules\Notifications\Channels\SmsDriverFactory;
use App\Modules\Notifications\Channels\SmsSender;
use App\Modules\Notifications\Listeners\NotifyBookedMembersOfCancellation;
use App\Modules\Notifications\Listeners\NotifyManagersOfPurchase;
use App\Modules\Notifications\Listeners\NotifyStaffOfExpiry;
use App\Modules\Notifications\Listeners\SendBookingConfirmation;
use App\Modules\Notifications\Listeners\SendPaymentReceipt;
use App\Modules\Notifications\Repositories\Contracts\InAppNotificationRepositoryContract;
use App\Modules\Notifications\Repositories\Eloquent\InAppNotificationRepository;
use App\Modules\Payments\Events\PaymentRecorded;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class NotificationsServiceProvider extends ServiceProvider
{
    public array $bindings = [
        InAppNotificationRepositoryContract::class => InAppNotificationRepository::class,
    ];

    public function register(): void
    {
        // SMS driver selection: SMS_DRIVER=log (development default, writes
        // to the application log) or SMS_DRIVER=http (generic production
        // gateway — see config/sms.php). The driver name is validated here
        // so a typo fails fast at boot; the implementation is resolved
        // lazily so runtime config changes (and tests) can swap drivers.
        SmsDriverFactory::className((string) config('sms.driver', 'log'));

        $this->app->bind(
            SmsSender::class,
            fn ($app) => $app->make(
                SmsDriverFactory::className((string) config('sms.driver', 'log')),
            ),
        );
    }

    public function boot(): void
    {
        Event::listen(PaymentRecorded::class, SendPaymentReceipt::class);
        Event::listen(MembershipPurchased::class, NotifyManagersOfPurchase::class);
        Event::listen(MembershipExpired::class, NotifyStaffOfExpiry::class);
        Event::listen(MemberBookedSession::class, SendBookingConfirmation::class);
        Event::listen(SessionCancelled::class, NotifyBookedMembersOfCancellation::class);
    }
}
