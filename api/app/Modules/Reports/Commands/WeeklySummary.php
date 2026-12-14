<?php

declare(strict_types=1);

namespace App\Modules\Reports\Commands;

use App\Core\Mail\BrandedMail;
use App\Modules\Dashboard\Queries\DashboardStatsQuery;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class WeeklySummary extends Command
{
    protected $signature = 'reports:weekly-summary';

    protected $description = 'Email a weekly activity summary to gym owners/admins';

    public function handle(DashboardStatsQuery $stats): int
    {
        $data = $stats->get();

        $owners = User::query()
            ->whereHas('role', fn ($query) => $query->where('slug', Role::ADMIN))
            ->whereNotNull('email')
            ->get();

        if ($owners->isEmpty()) {
            $this->warn('No admin email recipients found.');

            return self::SUCCESS;
        }

        $lines = [
            sprintf('Members: %d (with active subscription: %d)', $data['members']['total'], $data['members']['with_active_membership']),
            sprintf('Visits today: %d · currently inside: %d', $data['attendance']['visits_today'], $data['attendance']['currently_inside']),
            sprintf('Expiring soon: %d · members with debts: %d', $data['members']['expiring_soon'], $data['members']['with_debts']),
        ];

        foreach ($owners as $owner) {
            Mail::html(
                BrandedMail::html(
                    'Weekly gym summary',
                    $lines,
                    action: ['url' => rtrim((string) config('app.frontend_url'), '/').'/dashboard', 'label' => 'Open dashboard'],
                    kicker: 'Weekly report',
                ),
                fn ($message) => $message->to($owner->email)->subject((string) config('app.name').' — weekly summary'),
            );
        }

        $this->info('Weekly summary sent to '.$owners->count().' admin(s).');

        return self::SUCCESS;
    }
}
