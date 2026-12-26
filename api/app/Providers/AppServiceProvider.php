<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Foundation\Http\Events\RequestHandled::class,
            \App\Modules\Analytics\Services\RecordActivity::class,
        );

        Model::preventLazyLoading(! app()->isProduction());

        // Auth endpoints: 10 attempts per minute per IP + identity pair.
        RateLimiter::for('auth', function (Request $request) {
            $identity = (string) ($request->input('email') ?: $request->input('phone') ?: '');

            return Limit::perMinute(10)->by($request->ip().'|'.$identity);
        });

        // General API budget for authenticated traffic.
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(240)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('analytics', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip());
        });
    }
}
