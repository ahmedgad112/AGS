<?php

namespace App\Providers;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\ExceptionResponse;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Pages are rendered in the browser. A server render cannot know the visitor's language or theme,
        // and SEO tags are written by the Blade root instead.
        config(['inertia.ssr.enabled' => false]);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureErrorPages();

        RateLimiter::for('public-forms', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        Gate::before(fn (User $user): ?bool => $user->isSuperAdmin() ? true : null);
    }

    /** Show translated error pages in place of the framework's defaults. */
    protected function configureErrorPages(): void
    {
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response) {
            $status = $response->statusCode();
            $hidden = in_array($status, [500, 503], true) && ! config('app.debug');

            if ($hidden || in_array($status, [403, 404], true)) {
                // An unknown address never reaches the web middleware, so apply the visitor's choices here.
                SetLocale::apply($response->request);
                View::share('appearance', $response->request->cookie('appearance') ?? 'system');

                return $response->render('ErrorPage', ['status' => $status])->withSharedData();
            }

            return null;
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
