<?php

use App\Modules\Attendance\Providers\AttendanceServiceProvider;
use App\Modules\Classes\Providers\ClassesServiceProvider;
use App\Modules\Finance\Providers\FinanceServiceProvider;
use App\Modules\Identity\Providers\IdentityServiceProvider;
use App\Modules\Members\Providers\MembersServiceProvider;
use App\Modules\Memberships\Providers\MembershipsServiceProvider;
use App\Modules\Notifications\Providers\NotificationsServiceProvider;
use App\Modules\Payments\Providers\PaymentsServiceProvider;
use App\Modules\Settings\Providers\SettingsServiceProvider;
use App\Modules\Staff\Providers\StaffServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    IdentityServiceProvider::class,
    MembersServiceProvider::class,
    MembershipsServiceProvider::class,
    PaymentsServiceProvider::class,
    FinanceServiceProvider::class,
    AttendanceServiceProvider::class,
    ClassesServiceProvider::class,
    StaffServiceProvider::class,
    NotificationsServiceProvider::class,
    SettingsServiceProvider::class,
];
