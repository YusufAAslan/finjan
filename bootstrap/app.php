<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\IsAdmin;
use App\Http\Middleware\IsMember;
use App\Http\Middleware\IsStaff;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Hostinger (and most shared hosts) terminate TLS in front of PHP.
        // Only the scheme is taken from the proxy. A forged X-Forwarded-Host would end up in
        // password reset links. X-Forwarded-For is ignored because Hostinger already puts the
        // visitor's IP in REMOTE_ADDR, and trusting it lets visitors pick their own IP.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_PROTO);
        // Accepts only the APP_URL host and its subdomains (skipped in local and tests).
        $middleware->trustHosts();

        $middleware->web(append: [
            SetLocale::class,
            EnsureUserIsActive::class,
        ]);

        $middleware->alias([
            'admin' => IsAdmin::class,
            'staff' => IsStaff::class,
            'member' => IsMember::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
