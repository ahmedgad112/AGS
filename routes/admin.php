<?php

use App\Enums\Permission;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LeadController;
use App\Http\Controllers\Admin\MessageController;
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

        Route::controller(ContentController::class)->prefix('content/{type}')->name('content.')->whereNumber('id')->group(function () {
            Route::get('/', 'index')->middleware('can:'.Permission::ContentView->value)->name('index');
            Route::get('create', 'create')->middleware('can:'.Permission::ContentCreate->value)->name('create');
            Route::post('/', 'store')->middleware('can:'.Permission::ContentCreate->value)->name('store');
            Route::get('{id}/edit', 'edit')->middleware('can:'.Permission::ContentUpdate->value)->name('edit');
            Route::put('{id}', 'update')->middleware('can:'.Permission::ContentUpdate->value)->name('update');
            Route::delete('{id}', 'destroy')->middleware('can:'.Permission::ContentDelete->value)->name('destroy');
        });

        Route::middleware('can:'.Permission::LeadsView->value)->group(function () {
            Route::get('leads', [LeadController::class, 'index'])->name('leads.index');
            Route::get('leads/{lead}', [LeadController::class, 'show'])->name('leads.show');
            Route::get('attachments/{attachment}', [LeadController::class, 'download'])->name('attachments.download');
            Route::get('messages', [MessageController::class, 'index'])->name('messages.index');
        });
        Route::middleware('can:'.Permission::LeadsUpdate->value)->group(function () {
            Route::put('leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
            Route::put('messages/{message}', [MessageController::class, 'update'])->name('messages.update');
        });

        Route::get('settings', [SettingController::class, 'edit'])
            ->middleware('can:'.Permission::SettingsView->value)->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])
            ->middleware('can:'.Permission::SettingsUpdate->value)->name('settings.update');

        Route::get('audit-logs', AuditLogController::class)
            ->middleware('can:'.Permission::AuditView->value)->name('audit-logs.index');
    });
