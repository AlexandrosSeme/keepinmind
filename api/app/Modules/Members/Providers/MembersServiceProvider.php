<?php

declare(strict_types=1);

namespace App\Modules\Members\Providers;

use App\Modules\Members\Events\MemberRegistered;
use App\Modules\Members\Listeners\RefreshWelcomeAnnouncementAudience;
use App\Modules\Members\Listeners\SendMemberWelcomeEmail;
use App\Modules\Members\Repositories\Contracts\BodyMeasurementRepositoryContract;
use App\Modules\Members\Repositories\Contracts\MemberRepositoryContract;
use App\Modules\Members\Repositories\Eloquent\BodyMeasurementRepository;
use App\Modules\Members\Repositories\Eloquent\MemberRepository;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class MembersServiceProvider extends ServiceProvider
{
    public array $bindings = [
        MemberRepositoryContract::class => MemberRepository::class,
        BodyMeasurementRepositoryContract::class => BodyMeasurementRepository::class,
    ];

    public function boot(): void
    {
        Event::listen(MemberRegistered::class, SendMemberWelcomeEmail::class);
        Event::listen(MemberRegistered::class, RefreshWelcomeAnnouncementAudience::class);
    }
}
