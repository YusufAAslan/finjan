<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->check() || ! auth()->user()->hasAnyRole(['admin', 'staff'])) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('messages.unauthorized')], 403);
            }
            abort(403, __('messages.unauthorized'));
        }

        return $next($request);
    }
}
