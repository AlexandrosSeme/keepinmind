<?php

declare(strict_types=1);

namespace App\Modules\Payments\Providers;

use App\Modules\Payments\Repositories\Contracts\PaymentRepositoryContract;
use App\Modules\Payments\Repositories\Eloquent\PaymentRepository;
use Illuminate\Support\ServiceProvider;

class PaymentsServiceProvider extends ServiceProvider
{
    public array $bindings = [
        PaymentRepositoryContract::class => PaymentRepository::class,
    ];
}
