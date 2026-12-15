<?php

namespace App\Http\Middleware;

use App\Enums\Permission;
use App\Http\Controllers\ClientPreviewController;
use App\Models\Client;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'locale' => app()->getLocale(),
            'direction' => app()->getLocale() === 'ar' ? 'rtl' : 'ltr',
            'company' => fn (): array => app(SettingsService::class)->branding(),
            'auth' => [
                'user' => $request->user(),
                'permissions' => fn (): array => $request->user()
                    ? array_values(array_filter(Permission::values(), fn (string $permission): bool => $request->user()->can($permission)))
                    : [],
            ],
            'impersonating' => fn (): ?string => $request->hasSession() && $request->session()->has('impersonator_id') ? $request->user()?->name : null,
            'previewing' => fn (): ?string => $request->hasSession() && $request->session()->has(ClientPreviewController::KEY) && $request->user()?->isSuperAdmin()
                ? Client::withTrashed()->where('id', $request->session()->get(ClientPreviewController::KEY))->first()?->name
                : null,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
