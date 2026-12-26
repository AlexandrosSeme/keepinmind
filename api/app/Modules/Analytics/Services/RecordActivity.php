<?php

namespace App\Modules\Analytics\Services;

use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RecordActivity
{
    public function handle(RequestHandled $event): void
    {
        $request = $event->request;
        if (! $request->is('api/v1/*') || $request->isMethod('OPTIONS')) {
            return;
        }
        try {
            $name = Str::after((string) $request->route()?->getName(), 'api.');
            if (str_starts_with($name, 'analytics.') && $name !== 'analytics.revoke') {
                return;
            }
            $action = match ($name) {
                'auth.login', 'portal.login', 'portal.login.email', 'portal.otp.verify' => 'login',
                'auth.logout', 'portal.logout' => 'logout',
                'portal.bookings.store', 'bookings.store' => 'book',
                'portal.bookings.cancel', 'portal.bookings.destroy', 'bookings.cancel' => 'cancel',
                'payments.store' => 'payment',
                'memberships.renew' => 'renew',
                'portal.entry.scan', 'attendance.check-in' => 'scan',
                'members.portal-pin.reset' => 'reset',
                'members.portal-devices.approve' => 'approve',
                'analytics.revoke' => 'revoke',
                default => null,
            };
            $key = $request->header('X-Melos-Visit');
            $start = $request->server('REQUEST_TIME_FLOAT');
            DB::table('analytics_events')->insert([
                'session_key' => $action && Str::isUuid($key) ? $key : null,
                'user_id' => $action && $action !== 'login' ? $request->user()?->id : null,
                'action' => $action,
                'status' => $event->response->getStatusCode(),
                'ms' => $start ? max(0, round((microtime(true) - $start) * 1000)) : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Telemetry must not turn a completed operation into a failed request.
            report($e);
        }
    }
}
