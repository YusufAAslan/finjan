<?php

use App\Http\Middleware\IsAdmin;
use App\Http\Middleware\IsMember;
use App\Http\Middleware\IsStaff;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Exceptions\UnauthorizedException as SpatieUnauthorized;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Apply locale detection to every web request
        $middleware->web(append: [SetLocale::class]);

        // Named middleware aliases for use in routes
        $middleware->alias([
            // Legacy custom middleware (kept for backward compatibility)
            'admin'  => IsAdmin::class,
            'staff'  => IsStaff::class,
            'member' => IsMember::class,

            // Spatie RBAC middleware
            'role'               => RoleMiddleware::class,
            'permission'         => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        /**
         * Shared redirect logic for any 403 / unauthorized situation.
         * Returns a RedirectResponse (web) or JsonResponse (API) with a localised
         * error message.
         *
         * Scenarios handled:
         *  • Member visits an admin/staff URL          → member dashboard
         *  • Staff visits an admin-only URL            → admin dashboard
         *  • Unauthenticated visitor hits a protected  → login page
         *  • Any JSON / API caller                     → 403 JSON body (RFC-7807)
         */
        $handle403 = function (Request $request): \Illuminate\Http\Response|\Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse {
            $message = __('messages.unauthorized');

            if ($request->expectsJson()) {
                return response()->json([
                    'status'  => 403,
                    'message' => $message,
                ], 403);
            }

            if (! auth()->check()) {
                return redirect()->route('login')->with('error', $message);
            }

            $user = auth()->user();

            // A club member tried to reach an admin/staff-only area
            if ($user->hasRole('member')) {
                return redirect()->route('member.dashboard')->with('error', $message);
            }

            // A staff member tried to reach an admin-only sub-route
            if ($user->hasAnyRole(['admin', 'staff'])) {
                return redirect()->route('admin.dashboard')->with('error', $message);
            }

            // Fallback: send back home
            return redirect()->route('home')->with('error', $message);
        };

        // ── Spatie role/permission middleware throws UnauthorizedException ─────
        $exceptions->render(function (SpatieUnauthorized $e, Request $request) use ($handle403) {
            return $handle403($request);
        });

        // ── abort(403) from custom middleware (IsAdmin / IsMember / IsStaff) ──
        $exceptions->render(function (HttpException $e, Request $request) use ($handle403) {
            if ($e->getStatusCode() === 403) {
                return $handle403($request);
            }
        });

    })->create();
