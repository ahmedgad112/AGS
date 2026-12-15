<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified as Middleware;

/** A Super Admin signed in as someone sees their pages even before their email is confirmed. */
class EnsureEmailIsVerified extends Middleware
{
    public function handle($request, Closure $next, $redirectToRoute = null)
    {
        if ($request->hasSession() && $request->session()->has('impersonator_id')) {
            return $next($request);
        }

        return parent::handle($request, $next, $redirectToRoute);
    }
}
