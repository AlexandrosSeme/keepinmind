<?php

declare(strict_types=1);

namespace App\Modules\Finance\Commands;

use App\Modules\Finance\Services\InvoiceService;
use Illuminate\Console\Command;

class MarkInvoicesOverdue extends Command
{
    protected $signature = 'finance:mark-overdue';

    protected $description = 'Transitions open invoices past their due date to overdue';

    public function handle(InvoiceService $invoices): int
    {
        $overdue = $invoices->markOverdue();
        $this->info(sprintf('Marked %d invoices as overdue.', count($overdue)));

        return self::SUCCESS;
    }
}
