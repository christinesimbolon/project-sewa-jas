<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminPin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->runningUnitTests()) {
            return $next($request);
        }

        $user = $request->user();
        if (! $user || ! $user->isAdmin()) {
            return $next($request);
        }

        if ($request->routeIs('admin.pin.*')) {
            return $next($request);
        }

        if (! $request->session()->get('admin_pin_verified')) {
            return redirect()->route('admin.pin.verify');
        }

        return $next($request);
    }
}
