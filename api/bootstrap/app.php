<?php

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Core\Infrastructure\Http\Middleware\EnsurePermission;
use App\Core\Infrastructure\Http\Middleware\EnsureStaff;
use App\Core\Infrastructure\Http\Middleware\ForceJsonResponse;
use App\Core\Infrastructure\Http\Middleware\SecurityHeaders;
use App\Modules\Identity\Exceptions\InvalidCredentialsException;
use App\Modules\Portal\Exceptions\PortalLoginException;
use App\Modules\Portal\Exceptions\PortalOtpException;
use App\Modules\Portal\Exceptions\PortalPinException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withCommands([
        \App\Modules\Memberships\Commands\ExpireMemberships::class,
        \App\Modules\Finance\Commands\MarkInvoicesOverdue::class,
        \App\Modules\Reports\Commands\WeeklySummary::class,
        \App\Modules\Attendance\Commands\DropDuplicateCheckins::class,
    ])
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [
            ForceJsonResponse::class,
            SecurityHeaders::class,
        ]);

        $middleware->alias([
            'permission' => EnsurePermission::class,
            'staff' => EnsureStaff::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (DomainRuleViolationException $e, Request $request) {
            return response()->json([
                'message' => $e->getMessage(),
                'code' => 'domain_rule_violation',
            ], 422);
        });

        $exceptions->render(function (InvalidCredentialsException $e, Request $request) {
            return response()->json([
                'message' => $e->getMessage(),
                'code' => 'invalid_credentials',
            ], 401);
        });

        $exceptions->render(function (PortalLoginException $e, Request $request) {
            return response()->json([
                'message' => $e->getMessage(),
                'code' => 'portal_login_failed',
            ], 401);
        });

        $exceptions->render(function (PortalOtpException $e, Request $request) {
            $response = response()->json([
                'message' => $e->getMessage(),
                'code' => $e->errorCode,
                'retry_after' => $e->retryAfter,
            ], $e->status);

            if ($e->retryAfter !== null) {
                $response->header('Retry-After', (string) $e->retryAfter);
            }

            return $response;
        });

        $exceptions->render(function (PortalPinException $e, Request $request) {
            $response = response()->json([
                'message' => $e->getMessage(),
                'code' => $e->errorCode,
                'retry_after' => $e->retryAfter,
            ], $e->status);

            if ($e->retryAfter !== null) {
                $response->header('Retry-After', (string) $e->retryAfter);
            }

            return $response;
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            return response()->json([
                'message' => 'Unauthenticated.',
                'code' => 'unauthenticated',
            ], 401);
        });

        $exceptions->render(function (AuthorizationException $e, Request $request) {
            return response()->json([
                'message' => 'This action is unauthorized.',
                'code' => 'forbidden',
            ], 403);
        });

        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $e, Request $request) {
            return response()->json([
                'message' => 'Resource not found.',
                'code' => 'not_found',
            ], 404);
        });

        $exceptions->render(function (ValidationException $e, Request $request) {
            return response()->json([
                'message' => $e->getMessage(),
                'code' => 'validation_error',
                'errors' => $e->errors(),
            ], 422);
        });
    })->create();
