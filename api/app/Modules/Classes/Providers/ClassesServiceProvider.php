<?php

declare(strict_types=1);

namespace App\Modules\Classes\Providers;

use App\Modules\Classes\Repositories\Contracts\ClassSessionRepositoryContract;
use App\Modules\Classes\Repositories\Contracts\ClassTypeRepositoryContract;
use App\Modules\Classes\Repositories\Eloquent\ClassSessionRepository;
use App\Modules\Classes\Repositories\Eloquent\ClassTypeRepository;
use Illuminate\Support\ServiceProvider;

class ClassesServiceProvider extends ServiceProvider
{
    public array $bindings = [
        ClassTypeRepositoryContract::class => ClassTypeRepository::class,
        ClassSessionRepositoryContract::class => ClassSessionRepository::class,
    ];
}
