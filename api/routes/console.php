<?php

declare(strict_types=1);

use App\Modules\Finance\Commands\MarkInvoicesOverdue;
use App\Modules\Memberships\Commands\ExpireMemberships;
use App\Modules\Reports\Commands\WeeklySummary;
use Illuminate\Support\Facades\Schedule;

Schedule::command(ExpireMemberships::class)->dailyAt('00:05');
Schedule::command(MarkInvoicesOverdue::class)->dailyAt('00:10');
Schedule::command(WeeklySummary::class)->weeklyOn(1, '07:00');

Schedule::call(fn () => \Illuminate\Support\Facades\DB::table('analytics_events')
    ->where('created_at', '<', now()->subDays(90))->delete())->dailyAt('02:40');

Schedule::call(fn () => app(\App\Modules\Notifications\Services\AnnouncementService::class)->purgeExpired())
    ->everyMinute();
