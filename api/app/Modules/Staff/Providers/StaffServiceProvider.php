<?php

declare(strict_types=1);

namespace App\Modules\Staff\Providers;

use App\Modules\Staff\Repositories\Contracts\StaffMemberRepositoryContract;
use App\Modules\Staff\Repositories\Eloquent\StaffMemberRepository;
use Illuminate\Support\ServiceProvider;

class StaffServiceProvider extends ServiceProvider
{
    public array $bindings = [
        StaffMemberRepositoryContract::class => StaffMemberRepository::class,
    ];
}
