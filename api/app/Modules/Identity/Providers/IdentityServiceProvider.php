<?php

declare(strict_types=1);

namespace App\Modules\Identity\Providers;

use App\Modules\Identity\Repositories\Contracts\RoleRepositoryContract;
use App\Modules\Identity\Repositories\Contracts\UserRepositoryContract;
use App\Modules\Identity\Repositories\Eloquent\RoleRepository;
use App\Modules\Identity\Repositories\Eloquent\UserRepository;
use Illuminate\Support\ServiceProvider;

class IdentityServiceProvider extends ServiceProvider
{
    public array $bindings = [
        UserRepositoryContract::class => UserRepository::class,
        RoleRepositoryContract::class => RoleRepository::class,
    ];
}
