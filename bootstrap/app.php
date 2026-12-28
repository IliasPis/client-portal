<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureClientSide;
use App\Http\Middleware\EnsureStaffSide;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // A changed password signs out every other device.
        $middleware->authenticateSessions();

        $middleware->web(append: [
            SecurityHeaders::class,
            SetLocale::class,
            EnsureAccountIsActive::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'side.staff' => EnsureStaffSide::class,
            'side.client' => EnsureClientSide::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->expectsJson());

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            $status = $response->getStatusCode();

            // An error page needs the data of the middleware group "web". An
            // error that comes earlier keeps the plain page of Laravel.
            if ($request->expectsJson() || Inertia::getShared('locale') === null) {
                return $response;
            }

            // A form was open for longer than the session, or was sent too
            // often. Going back keeps what the person has typed.
            if (! $request->isMethodSafe() && in_array($status, [419, 429], true)) {
                return back()->withErrors(['session' => __($status === 419 ? 'auth.expired' : 'auth.too_many_requests')]);
            }

            if (! in_array($status, [403, 404, 429, 500], true) || ($status === 500 && config('app.debug'))) {
                return $response;
            }

            return Inertia::render('Error', ['status' => $status])->toResponse($request)->setStatusCode($status);
        });
    })->create();
