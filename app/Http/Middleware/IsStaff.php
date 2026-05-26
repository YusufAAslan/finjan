<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        // Admins also have staff-level access
        if (! auth()->check() || (! auth()->user()->isStaff() && ! auth()->user()->isAdmin())) {
            abort(403, __('messages.unauthorized'));
        }

        return $next($request);
    }
}
