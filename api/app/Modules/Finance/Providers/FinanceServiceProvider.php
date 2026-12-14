<?php

declare(strict_types=1);

namespace App\Modules\Finance\Providers;

use App\Modules\Finance\Repositories\Contracts\ExpenseRepositoryContract;
use App\Modules\Finance\Repositories\Contracts\InvoiceRepositoryContract;
use App\Modules\Finance\Repositories\Eloquent\ExpenseRepository;
use App\Modules\Finance\Repositories\Eloquent\InvoiceRepository;
use Illuminate\Support\ServiceProvider;

class FinanceServiceProvider extends ServiceProvider
{
    public array $bindings = [
        InvoiceRepositoryContract::class => InvoiceRepository::class,
        ExpenseRepositoryContract::class => ExpenseRepository::class,
    ];
}
