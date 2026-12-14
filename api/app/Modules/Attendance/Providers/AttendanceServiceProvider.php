<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Providers;

use App\Modules\Attendance\Repositories\Contracts\EntranceLogRepositoryContract;
use App\Modules\Attendance\Repositories\Contracts\VisitRepositoryContract;
use App\Modules\Attendance\Repositories\Eloquent\EntranceLogRepository;
use App\Modules\Attendance\Repositories\Eloquent\VisitRepository;
use Illuminate\Support\ServiceProvider;

class AttendanceServiceProvider extends ServiceProvider
{
    public array $bindings = [
        VisitRepositoryContract::class => VisitRepository::class,
        EntranceLogRepositoryContract::class => EntranceLogRepository::class,
    ];
}
