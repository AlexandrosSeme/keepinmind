<?php

declare(strict_types=1);

use App\Modules\Analytics\Controllers\AnalyticsController;
use App\Modules\Analytics\Controllers\PageViewController;
use App\Modules\Attendance\Controllers\AttendanceController;
use App\Modules\Classes\Controllers\ClassBookingController;
use App\Modules\Classes\Controllers\ClassSessionController;
use App\Modules\Classes\Controllers\ClassTypeController;
use App\Core\Infrastructure\Http\Middleware\EnsureStaff;
use App\Modules\Dashboard\Controllers\DashboardController;
use App\Modules\Finance\Controllers\ExpenseController;
use App\Modules\Finance\Controllers\InvoiceController;
use App\Modules\Identity\Controllers\AuthController;
use App\Modules\Identity\Controllers\RoleController;
use App\Modules\Identity\Controllers\UserController;
use App\Modules\Members\Controllers\MeasurementController;
use App\Modules\Members\Controllers\MemberController;
use App\Modules\Members\Controllers\MemberMedicalDocumentController;
use App\Modules\Members\Controllers\MemberPhotoController;
use App\Modules\Memberships\Controllers\MembershipController;
use App\Modules\Memberships\Controllers\MembershipPlanController;
use App\Modules\Notifications\Controllers\AnnouncementController;
use App\Modules\Notifications\Controllers\AnnouncementTemplateController;
use App\Modules\Notifications\Controllers\NotificationController;
use App\Modules\Payments\Controllers\PaymentController;
use App\Modules\Portal\Controllers\PortalAuthController;
use App\Modules\Portal\Controllers\PortalBookingController;
use App\Modules\Portal\Controllers\PortalController;
use App\Modules\Portal\Controllers\PortalDeviceApprovalController;
use App\Modules\Portal\Controllers\PortalDeviceController;
use App\Modules\Portal\Controllers\PortalEntryController;
use App\Modules\Portal\Controllers\PortalMeasurementController;
use App\Modules\Portal\Controllers\PortalNotificationController;
use App\Modules\Portal\Controllers\PortalPushController;
use App\Modules\Portal\Controllers\PortalWaitlistController;
use App\Modules\Portal\Controllers\PortalScheduleController;
use App\Modules\Portal\Middleware\EnsureMember;
use App\Modules\Reports\Controllers\ReportController;
use App\Modules\Settings\Controllers\SettingController;
use App\Modules\Staff\Controllers\StaffController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MELOS Gym Manager — API v1
|--------------------------------------------------------------------------
| Versioned REST surface consumed by the Next.js frontend. Sanctum bearer
| tokens authenticate requests; module permissions authorize them. All
| business logic lives in module application services — never in closures.
|
*/

Route::prefix('v1')->name('api.')->group(function (): void {
    Route::post('/demo-request', function (Request $request) {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'gym' => 'required|string|max:150',
            'email' => 'required|email|max:150',
            'phone' => 'nullable|string|max:40',
        ]);

        abort_if(in_array(config('mail.default'), ['log', 'array'], true), 503);

        $body = collect($data)->map(fn ($value, $key) => "$key: $value")->implode("\n");
        $sent = Mail::raw($body, fn ($message) => $message
            ->to('info@melos.gr')
            ->subject('Melos – Αίτημα παρουσίασης'));

        return response()->json(['sent' => (bool) $sent], $sent ? 200 : 503);
    })->middleware('throttle:5,1');

    Route::get('/ping', fn () => response()->json([
        'data' => ['app' => 'MELOS Gym Manager API', 'version' => 'v1', 'time' => now()->toIso8601String()],
    ]))->name('ping');

    Route::post('/analytics/pulse', [PageViewController::class, 'pulse'])->middleware('throttle:analytics')->name('analytics.pulse');
    Route::middleware('throttle:analytics')
        ->post('/analytics/page-views', [PageViewController::class, 'store'])
        ->name('analytics.page-views.store');

    // --- Public (rate limited) -------------------------------------------------
    Route::middleware('throttle:auth')->group(function (): void {
        Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');
        Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword'])->name('auth.forgot-password');
        Route::post('/auth/reset-password', [AuthController::class, 'resetPassword'])->name('auth.reset-password');
    });

    // --- Member portal (phone or email+password login, member tokens only) ------
    Route::get('/portal/config', [PortalAuthController::class, 'config'])->name('portal.config');
    Route::middleware('signed')->get('/portal/unsubscribe/{member}', [PortalNotificationController::class, 'unsubscribe'])
        ->whereNumber('member')->name('portal.unsubscribe');

    Route::middleware('throttle:auth')->group(function (): void {
        Route::post('/portal/login', [PortalAuthController::class, 'login'])->name('portal.login');
        Route::post('/portal/pin', [PortalAuthController::class, 'setupPin'])->name('portal.pin.setup');
        Route::post('/portal/phone-check', [PortalAuthController::class, 'phoneCheck'])->name('portal.phone-check');
        Route::post('/portal/register', [PortalAuthController::class, 'register'])->name('portal.register');
        Route::post('/portal/login/email', [PortalAuthController::class, 'loginEmail'])->name('portal.login.email');

        // Phone sign-in: request a 6-digit SMS code, then verify it.
        Route::post('/portal/otp/request', [PortalAuthController::class, 'requestOtp'])->name('portal.otp.request');
        Route::post('/portal/otp/verify', [PortalAuthController::class, 'verifyOtp'])->name('portal.otp.verify');

        // Email-based password recovery for members who have set an email.
        Route::post('/portal/password/forgot', [PortalAuthController::class, 'forgotPassword'])->name('portal.password.forgot');
        Route::post('/portal/password/reset', [PortalAuthController::class, 'resetPassword'])->name('portal.password.reset');
    });

    Route::middleware(['auth:sanctum', EnsureMember::class])->prefix('portal')->group(function (): void {
        Route::post('/logout', [PortalAuthController::class, 'logout'])->name('portal.logout');
        Route::put('/me/credentials', [PortalAuthController::class, 'credentials'])->name('portal.credentials');
        Route::put('/me/pin', [PortalAuthController::class, 'changePin'])->name('portal.pin.change');
        Route::put('/me/email-preferences', [PortalAuthController::class, 'emailPreferences'])->name('portal.email-preferences');
        Route::get('/me', [PortalController::class, 'me'])->name('portal.me');
        Route::get('/visits', [PortalController::class, 'visits'])->name('portal.visits');
        Route::get('/visits/stats', [PortalController::class, 'visitStats'])->name('portal.visits.stats');
        Route::get('/announcements', [PortalController::class, 'announcements'])->name('portal.announcements');
        Route::get('/qr-token', [PortalController::class, 'qrToken'])->name('portal.qr-token');

        // Self check-in: member scans the static gym-entrance QR code and
        // the visit is recorded exactly like a staff-kiosk scan.
        Route::post('/entry', [PortalEntryController::class, 'scan'])->name('portal.entry.scan');
        Route::get('/schedule', [PortalScheduleController::class, 'index'])->name('portal.schedule');
        Route::get('/bookings', [PortalBookingController::class, 'index'])->name('portal.bookings.index');
        Route::post('/bookings', [PortalBookingController::class, 'store'])->name('portal.bookings.store');
        Route::delete('/bookings/{booking}', [PortalBookingController::class, 'destroy'])
            ->whereNumber('booking')->name('portal.bookings.destroy');
        Route::post('/bookings/{booking}/cancel', [PortalBookingController::class, 'cancel'])
            ->whereNumber('booking')->name('portal.bookings.cancel');

        // Self-service waitlist for full classes.
        Route::post('/classes/{class}/waitlist', [PortalWaitlistController::class, 'store'])
            ->whereNumber('class')->name('portal.classes.waitlist.store');
        Route::delete('/classes/{class}/waitlist', [PortalWaitlistController::class, 'destroy'])
            ->whereNumber('class')->name('portal.classes.waitlist.destroy');

        // Member notification inbox + web-push subscriptions.
        Route::get('/notifications', [PortalNotificationController::class, 'index'])->name('portal.notifications.index');
        Route::post('/notifications/read-all', [PortalNotificationController::class, 'readAll'])->name('portal.notifications.read-all');
        Route::post('/notifications/{notification}/read', [PortalNotificationController::class, 'read'])
            ->whereNumber('notification')->name('portal.notifications.read');
        Route::post('/push/subscribe', [PortalPushController::class, 'subscribe'])->name('portal.push.subscribe');
        Route::delete('/push/subscribe', [PortalPushController::class, 'destroy'])->name('portal.push.destroy');

        // Self-service devices (which devices use this membership)
        Route::get('/devices', [PortalDeviceController::class, 'index'])->name('portal.devices.index');
        Route::delete('/devices/{device}', [PortalDeviceController::class, 'destroy'])
            ->whereNumber('device')->name('portal.devices.destroy');

        // Self-service progress tracking (body measurements)
        Route::get('/measurements', [PortalMeasurementController::class, 'index'])->name('portal.measurements.index');
        Route::post('/measurements', [PortalMeasurementController::class, 'store'])->name('portal.measurements.store');
    });

    // --- Authenticated (staff only) ----------------------------------------------
    Route::middleware(['auth:sanctum', EnsureStaff::class])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::put('/auth/password', [AuthController::class, 'updatePassword'])->name('auth.password');

        // Dashboard
        Route::middleware('permission:dashboard.view')
            ->get('/dashboard', [DashboardController::class, 'show'])->name('dashboard.show');

        Route::get('/analytics/activity', [AnalyticsController::class,'activity'])->name('analytics.activity');
        Route::get('/analytics/traffic', [AnalyticsController::class, 'traffic'])->middleware('throttle:45,1')->name('analytics.traffic');
        Route::get('/analytics/insights', [AnalyticsController::class, 'insights'])->name('analytics.insights');
        Route::get('/analytics/members', [AnalyticsController::class, 'members'])->name('analytics.members');
        Route::get('/analytics/security', [AnalyticsController::class, 'security'])->name('analytics.security');
        Route::delete('/analytics/access/{id}', [AnalyticsController::class, 'revoke'])->whereNumber('id')->name('analytics.revoke');
        Route::get('/analytics/overview', [AnalyticsController::class, 'overview'])->name('analytics.overview');
        Route::get('/analytics/sessions', [AnalyticsController::class, 'sessions'])->name('analytics.sessions');
        Route::get('/analytics/sessions/{sessionKey}', [AnalyticsController::class, 'show'])
            ->whereUuid('sessionKey')
            ->name('analytics.sessions.show');

        // Members
        Route::middleware('permission:members.view')->group(function (): void {
            Route::get('/members', [MemberController::class, 'index'])->name('members.index');
            Route::get('/members/{member}', [MemberController::class, 'show'])->name('members.show');
            Route::get('/portal-devices/pending', [PortalDeviceApprovalController::class, 'pending'])
                ->name('portal-devices.pending');
        });
        Route::middleware('permission:members.create')->group(function (): void {
            Route::post('/members/import', [MemberController::class, 'import'])->name('members.import');
            Route::post('/members', [MemberController::class, 'store'])->name('members.store');
        });
        Route::middleware('permission:members.update')
            ->put('/members/{member}', [MemberController::class, 'update'])->name('members.update');
        Route::middleware('permission:members.update')
            ->post('/members/{member}/portal-pin/reset', [MemberController::class, 'resetPortalPin'])
            ->name('members.portal-pin.reset');
        Route::middleware('permission:members.update')->group(function (): void {
            Route::post('/members/{member}/portal-devices/{device}/approve', [PortalDeviceApprovalController::class, 'approve'])
                ->whereNumber('device')
                ->name('members.portal-devices.approve');
            Route::post('/members/{member}/portal-devices/{device}/reject', [PortalDeviceApprovalController::class, 'reject'])
                ->whereNumber('device')
                ->name('members.portal-devices.reject');
        });
        Route::middleware('permission:members.delete')
            ->delete('/members/{member}', [MemberController::class, 'destroy'])->name('members.destroy');

        // Member photos (dashboard upload; authenticated streaming — never public)
        Route::middleware('permission:members.view')
            ->get('/members/{member}/photo', [MemberPhotoController::class, 'show'])->name('members.photo.show');
        Route::middleware('permission:members.view')
            ->get('/members/{member}/medical-document/{page}', [MemberMedicalDocumentController::class, 'show'])
            ->whereNumber('page')
            ->name('members.medical.show');
        Route::middleware('permission:members.update')->group(function (): void {
            Route::post('/members/{member}/photo', [MemberPhotoController::class, 'store'])->name('members.photo.store');
            Route::delete('/members/{member}/photo', [MemberPhotoController::class, 'destroy'])->name('members.photo.destroy');
            Route::post('/members/{member}/medical-document', [MemberMedicalDocumentController::class, 'store'])->name('members.medical.store');
            Route::delete('/members/{member}/medical-document', [MemberMedicalDocumentController::class, 'destroy'])->name('members.medical.destroy');

            // Body measurements (record from reception / bioanalysis)
            Route::post('/members/{member}/measurements', [MeasurementController::class, 'store'])->name('measurements.store');
            Route::delete('/measurements/{measurement}', [MeasurementController::class, 'destroy'])
                ->whereNumber('measurement')->name('measurements.destroy');
        });
        Route::middleware('permission:members.view')
            ->get('/members/{member}/measurements', [MeasurementController::class, 'indexForMember'])->name('measurements.index');

        // Membership plans
        Route::middleware('permission:memberships.view')->group(function (): void {
            Route::get('/membership-plans', [MembershipPlanController::class, 'index'])->name('plans.index');
            Route::get('/membership-plans/{plan}', [MembershipPlanController::class, 'show'])->name('plans.show');
        });
        Route::middleware('permission:memberships.update')->group(function (): void {
            Route::post('/membership-plans', [MembershipPlanController::class, 'store'])->name('plans.store');
            Route::put('/membership-plans/{plan}', [MembershipPlanController::class, 'update'])->name('plans.update');
            Route::delete('/membership-plans/{plan}', [MembershipPlanController::class, 'destroy'])->name('plans.destroy');
        });

        // Memberships (subscriptions)
        Route::middleware('permission:memberships.view')->group(function (): void {
            Route::get('/memberships', [MembershipController::class, 'index'])->name('memberships.index');
            Route::get('/memberships/{membership}', [MembershipController::class, 'show'])->name('memberships.show');
        });
        Route::middleware('permission:memberships.create')->group(function (): void {
            Route::post('/memberships', [MembershipController::class, 'purchase'])->name('memberships.purchase');
            Route::post('/memberships/{membership}/renew', [MembershipController::class, 'renew'])->name('memberships.renew');
        });
        Route::middleware('permission:memberships.update')->group(function (): void {
            Route::post('/memberships/{membership}/freeze', [MembershipController::class, 'freeze'])->name('memberships.freeze');
            Route::post('/memberships/{membership}/unfreeze', [MembershipController::class, 'unfreeze'])->name('memberships.unfreeze');
            Route::post('/memberships/{membership}/cancel', [MembershipController::class, 'cancel'])->name('memberships.cancel');
            Route::match(['put', 'patch'], '/memberships/{membership}/adjust', [MembershipController::class, 'adjust'])->name('memberships.adjust');
        });

        // Payments
        Route::middleware('permission:payments.view')->group(function (): void {
            Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
            Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        });
        Route::middleware('permission:payments.create')->group(function (): void {
            Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
            Route::put('/payments/{payment}', [PaymentController::class, 'update'])->name('payments.update');
            Route::delete('/payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');
        });
        Route::middleware('permission:payments.refund')
            ->post('/payments/{payment}/refund', [PaymentController::class, 'refund'])->name('payments.refund');

        // Finance (invoices, debts, expenses)
        Route::middleware('permission:finance.view')->group(function (): void {
            Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
            Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
            Route::get('/finance/debts', [InvoiceController::class, 'debts'])->name('finance.debts');
            Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
            Route::get('/expense-categories', [ExpenseController::class, 'categories'])->name('expenses.categories');
        });
        Route::middleware('permission:finance.manage')->group(function (): void {
            Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
            Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
            Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
            Route::post('/expense-categories', [ExpenseController::class, 'storeCategory'])->name('expenses.categories.store');
            Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
            Route::put('/invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
            Route::delete('/invoices/{invoice}', [InvoiceController::class, 'destroy'])->name('invoices.destroy');
            Route::post('/invoices/{invoice}/void', [InvoiceController::class, 'void'])->name('invoices.void');
            Route::put('/invoices/{invoice}/contact', [InvoiceController::class, 'updateContact'])->name('invoices.contact');
        });

        // Attendance (check-in)
        Route::middleware('permission:attendance.view')->group(function (): void {
            Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
            Route::get('/attendance/open', [AttendanceController::class, 'open'])->name('attendance.open');
            Route::get('/attendance/logs', [AttendanceController::class, 'logs'])->name('attendance.logs');

            // Legacy alias from the original Melos API contract.
            Route::get('/entrance-logs', [AttendanceController::class, 'logs'])->name('entrance-logs.index');
        });
        Route::middleware('permission:attendance.manage')->group(function (): void {
            Route::get('/attendance/gym-code', [AttendanceController::class, 'gymCode'])->name('attendance.gym-code');
            Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn'])->name('attendance.check-in');
            Route::post('/attendance/check-out', [AttendanceController::class, 'checkOut'])->name('attendance.check-out');
        });

        // Classes
        Route::middleware('permission:classes.view')->group(function (): void {
            Route::get('/class-types', [ClassTypeController::class, 'index'])->name('class-types.index');
            Route::get('/class-types/{class_type}', [ClassTypeController::class, 'show'])->name('class-types.show');
            Route::get('/class-sessions', [ClassSessionController::class, 'index'])->name('class-sessions.index');
            Route::get('/class-sessions/{session}', [ClassSessionController::class, 'show'])->name('class-sessions.show');
            Route::get('/members/{member}/bookings', [ClassBookingController::class, 'indexForMember'])->name('bookings.member');
        });
        Route::middleware('permission:classes.manage')->group(function (): void {
            Route::post('/class-types', [ClassTypeController::class, 'store'])->name('class-types.store');
            Route::put('/class-types/{class_type}', [ClassTypeController::class, 'update'])->name('class-types.update');
            Route::post('/class-sessions', [ClassSessionController::class, 'store'])->name('class-sessions.store');
            Route::put('/class-sessions/{session}', [ClassSessionController::class, 'update'])->name('class-sessions.update');
            Route::post('/class-sessions/{session}/cancel', [ClassSessionController::class, 'cancel'])->name('class-sessions.cancel');
        });
        Route::middleware('permission:classes.bookings')->group(function (): void {
            Route::post('/class-sessions/{session}/bookings', [ClassBookingController::class, 'book'])->name('bookings.store');
            Route::post('/class-bookings/{booking}/cancel', [ClassBookingController::class, 'cancel'])->name('bookings.cancel');
            Route::put('/class-bookings/{booking}/status', [ClassBookingController::class, 'updateStatus'])->name('bookings.status');
        });

        // Staff
        Route::middleware('permission:staff.view')
            ->get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::middleware('permission:staff.manage')->group(function (): void {
            Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
            Route::get('/staff/{staff_member}', [StaffController::class, 'show'])->name('staff.show');
            Route::put('/staff/{staff_member}', [StaffController::class, 'update'])->name('staff.update');
            Route::delete('/staff/{staff_member}', [StaffController::class, 'destroy'])->name('staff.destroy');
        });

        // Notifications (own notifications only)
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
        Route::put('/notifications/{notificationId}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::put('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

        // Announcements (member portal only — no SMS or email)
        Route::middleware('permission:announcements.view')
            ->get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
        Route::middleware('permission:announcements.view')
            ->get('/announcement-templates', [AnnouncementTemplateController::class, 'index'])->name('announcement-templates.index');
        Route::middleware('permission:announcements.manage')->group(function (): void {
            Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
            Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
            Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
            Route::post('/announcement-templates', [AnnouncementTemplateController::class, 'store'])->name('announcement-templates.store');
            Route::put('/announcement-templates/{announcement_template}', [AnnouncementTemplateController::class, 'update'])->name('announcement-templates.update');
            Route::delete('/announcement-templates/{announcement_template}', [AnnouncementTemplateController::class, 'destroy'])->name('announcement-templates.destroy');
        });

        // Staff audit trail
        Route::middleware('permission:reports.view')->get('/audit-logs', [App\Core\Audit\Controllers\AuditLogController::class, 'index'])
            ->name('audit-logs.index');

        // Reports
        Route::middleware('permission:reports.view')->group(function (): void {
            Route::get('/reports/revenue', [ReportController::class, 'revenue'])->name('reports.revenue');
            Route::get('/reports/attendance', [ReportController::class, 'attendance'])->name('reports.attendance');
            Route::get('/reports/memberships', [ReportController::class, 'memberships'])->name('reports.memberships');
        Route::get('/reports/{report}/export', [ReportController::class, 'export'])
            ->whereIn('report', ['revenue', 'attendance', 'memberships'])
            ->name('reports.export');
        });

        // Settings
        Route::middleware('permission:settings.manage')->group(function (): void {
            Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
            Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        });

        // Users & roles
        Route::middleware('permission:users.view')->group(function (): void {
            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
            Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        });
        Route::middleware('permission:users.manage')->group(function (): void {
            Route::post('/users', [UserController::class, 'store'])->name('users.store');
            Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
            Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
            Route::put('/roles/{roleId}/permissions', [RoleController::class, 'updatePermissions'])->name('roles.permissions');
        });
    });
});
