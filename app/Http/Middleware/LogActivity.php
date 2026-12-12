<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records every page opened, action taken and file downloaded by a signed-in person, including
 * refused attempts. Only the address is stored, never what was typed.
 */
class LogActivity
{
    /** @param  Closure(Request): (Response)  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $route = (string) $request->route()?->getName();

        // Partial reloads and profile pictures are parts of a page already recorded.
        if ($request->user() === null || $request->hasHeader('X-Inertia-Partial-Data') || $request->header('Purpose') === 'prefetch' || str_ends_with($route, '.avatar')) {
            return $response;
        }

        $event = match (true) {
            ! $request->isMethod('GET') => 'action',
            str_ends_with($route, '.download') || str_ends_with($route, '.export') => 'downloaded',
            default => 'visited',
        };

        AuditLog::activity($event, [
            'method' => $request->method(),
            'path' => '/'.ltrim($request->path(), '/'),
            'status' => $response->getStatusCode(),
        ]);

        return $response;
    }
}
