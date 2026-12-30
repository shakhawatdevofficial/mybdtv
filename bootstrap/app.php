<?php

use App\Http\Middleware\CheckRole;
use App\Http\Middleware\EnsureCustomer;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [
            __DIR__.'/../routes/web.php',
            __DIR__.'/../routes/auth.php',
            __DIR__.'/../routes/account.php',
            __DIR__.'/../routes/admin.php',
            __DIR__.'/../routes/reseller.php',
            __DIR__.'/../routes/isp.php',
            __DIR__.'/../routes/user.php',
            __DIR__.'/../routes/subscription.php',
            __DIR__.'/../routes/support.php',
            __DIR__.'/../routes/checkout.php',
        ],
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustHosts();
        $middleware->append(SecurityHeaders::class);
        $middleware->authenticateSessions();
        // Mail apps and Moneybag post here without a session. The unsubscribe link is signed, and what Moneybag sends
        // is checked with Moneybag itself.
        $middleware->validateCsrfTokens(except: ['unsubscribe', 'payments/notify/*']);
        // A push during a deployment must not get lost.
        $middleware->preventRequestsDuringMaintenance(except: ['deploy']);
        $middleware->web(append: [
            EnsureUserIsActive::class,
            HandleInertiaRequests::class,
        ]);
        $middleware->alias(['role' => CheckRole::class, 'customer' => EnsureCustomer::class]);
        $middleware->redirectGuestsTo(fn (): string => route('login'));
        $middleware->redirectUsersTo(fn (Request $request): string => route($request->user()->role->dashboardRoute()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*', 'user/stream') || $request->expectsJson(),
        );

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            $status = $response->getStatusCode();

            if ($request->is('api/*', 'user/stream') || $request->expectsJson()) {
                return $response;
            }

            if ($request->hasSession() && ! $request->isMethodSafe() && in_array($status, [419, 429], true)) {
                return back()->with('error', $status === 419
                    ? 'The page expired. Please try again.'
                    : 'Too many attempts. Please wait a minute and try again.');
            }

            if (in_array($status, [403, 404, 419, 429], true)) {
                return Inertia::render('error', ['status' => $status])->toResponse($request)->setStatusCode($status);
            }

            return $response;
        });
    })->create();
