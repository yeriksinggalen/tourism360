<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetTourismLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('tourism_locale', config('app.locale'));
        $locale = in_array($locale, ['id', 'en'], true) ? $locale : 'id';
        $user = $request->user();
        $staffWorkspace = $request->routeIs('dashboard', 'operations.*', 'capacity.*', 'analytics.*', 'learning.*');
        if ($user !== null && ! $user->hasRole('tourist') && $staffWorkspace) {
            $locale = 'id';
        }
        App::setLocale($locale);

        $response = $next($request);
        $response->headers->set('X-Tourism-Authenticated', auth()->check() ? 'true' : 'false');
        $response->headers->set('X-Tourism-Locale', $locale);

        return $response;
    }
}
