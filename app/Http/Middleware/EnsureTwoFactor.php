<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactor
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

        if ($request->routeIs('admin.2fa.*')) {
            return $next($request);
        }

        if (! $user->two_factor_confirmed_at) {
            return redirect()->route('admin.2fa.setup');
        }

        if (! $request->session()->get('2fa_verified')) {
            return redirect()->route('admin.2fa.verify');
        }

        return $next($request);
    }
}
