<?php

use App\Http\Middleware\EnsurePasswordChange;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SanitizeInput;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Aktifkan sanitasi otomatis di semua request web
        $middleware->web(append: [
            SanitizeInput::class,
            SecurityHeaders::class,
            EnsurePasswordChange::class,
        ]);

        // Alias middleware pembatas role: pakai ->middleware('admin') / 'role:AGENT'
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
            'role'  => EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
