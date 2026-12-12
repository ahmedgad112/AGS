<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const array SUPPORTED = ['en', 'ar'];

    /** @param  Closure(Request): (Response)  $next */
    public function handle(Request $request, Closure $next): Response
    {
        self::apply($request);

        return $next($request);
    }

    /** Use the account's language, then the visitor's cookie, then the default. */
    public static function apply(Request $request): void
    {
        $locale = $request->user()->locale ?? $request->cookie('locale');

        app()->setLocale(in_array($locale, self::SUPPORTED, true) ? $locale : config('app.locale'));
    }
}
