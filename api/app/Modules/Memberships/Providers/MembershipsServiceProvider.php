<?php

declare(strict_types=1);

namespace App\Modules\Memberships\Providers;

use App\Modules\Memberships\Repositories\Contracts\MembershipPlanRepositoryContract;
use App\Modules\Memberships\Repositories\Contracts\MembershipRepositoryContract;
use App\Modules\Memberships\Repositories\Eloquent\MembershipPlanRepository;
use App\Modules\Memberships\Repositories\Eloquent\MembershipRepository;
use Illuminate\Support\ServiceProvider;

class MembershipsServiceProvider extends ServiceProvider
{
    public array $bindings = [
        MembershipRepositoryContract::class => MembershipRepository::class,
        MembershipPlanRepositoryContract::class => MembershipPlanRepository::class,
    ];
}
