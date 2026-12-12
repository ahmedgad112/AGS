<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * While signed in as someone else, their credentials and account stay theirs: no password, email,
 * passkey, two-factor or deletion changes.
 */
class ProtectImpersonatedAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession() && $request->session()->has('impersonator_id')) {
            abort_if(
                $request->is('user/*', 'passkeys/*', 'settings/security')
                    || (! $request->isMethodSafe() && $request->is('settings/*')),
                403,
            );
        }

        return $next($request);
    }
}
