<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrustConfiguredProxies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\TrustProxies;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SecurityHeaders::class, EnsureActiveUser::class]);
        $middleware->alias(['role' => EnsureRole::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
        // Behind the NIC/NGC load balancer set TRUSTED_PROXIES in .env (comma-separated IPs).
        $middleware->replace(TrustProxies::class, TrustConfiguredProxies::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Never send passwords or OTPs to logs in validation failures.
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation', 'code']);
    })->create();
