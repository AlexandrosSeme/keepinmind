<?php

declare(strict_types=1);

namespace App\Modules\Settings\Providers;

use Illuminate\Support\ServiceProvider;

class SettingsServiceProvider extends ServiceProvider
{
    // Bindings live in the container by concrete type; the module has no
    // repository contracts because settings are a simple typed key store.
}
