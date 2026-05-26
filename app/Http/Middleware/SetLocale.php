<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Reads ?lang= query param or session value to set app locale.
     * Saves choice to session so it persists across requests.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supported = ['ar', 'en'];

        if ($request->has('lang') && in_array($request->get('lang'), $supported)) {
            session(['locale' => $request->get('lang')]);
        }

        $locale = session('locale', config('app.locale'));
        app()->setLocale(in_array($locale, $supported) ? $locale : 'ar');

        return $next($request);
    }
}
