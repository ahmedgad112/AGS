<?php

use App\Enums\Permission;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:'.Permission::AdminAccess->value])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::resource('users', UserController::class)
            ->only(['index', 'create', 'store', 'edit', 'update'])
            ->middlewareFor('index', 'can:'.Permission::UsersView->value)
            ->middlewareFor(['create', 'store'], 'can:'.Permission::UsersCreate->value)
            ->middlewareFor(['edit', 'update'], 'can:'.Permission::UsersUpdate->value);

        Route::resource('roles', RoleController::class)
            ->except('show')
            ->middlewareFor('index', 'can:'.Permission::RolesView->value)
            ->middlewareFor(['create', 'store'], 'can:'.Permission::RolesCreate->value)
            ->middlewareFor(['edit', 'update'], 'can:'.Permission::RolesUpdate->value)
            ->middlewareFor('destroy', 'can:'.Permission::RolesDelete->value);

        Route::get('settings', [SettingController::class, 'edit'])
            ->middleware('can:'.Permission::SettingsView->value)->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])
            ->middleware('can:'.Permission::SettingsUpdate->value)->name('settings.update');

        Route::get('audit-logs', AuditLogController::class)
            ->middleware('can:'.Permission::AuditView->value)->name('audit-logs.index');
    });
