<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Env;

// Disable non-thread-safe putenv() adapter to prevent .env race conditions
// under multithreaded PHP ZTS (e.g. Windows Apache mod_php) during concurrent requests.
Env::disablePutenv();

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
        ]);

        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'external.seeker' => \App\Http\Middleware\EnsureExternalSeeker::class,
            'seeker.profile' => \App\Http\Middleware\CheckSeekerProfile::class,
            'prevent.multiple.accepted' => \App\Http\Middleware\PreventMultipleAcceptedApplications::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
