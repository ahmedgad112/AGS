<?php

use App\Http\Controllers\ClientPreviewController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PreferenceController;
use App\Http\Middleware\LogActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

require __DIR__.'/site.php';

Route::patch('preferences', PreferenceController::class)->name('preferences.update');

Route::middleware(['auth', 'verified', LogActivity::class])->group(function () {
    Route::get('dashboard', fn (Request $request) => $request->user()->isStaff() && ! $request->session()->has(ClientPreviewController::KEY)
        ? redirect()->route('admin.dashboard')
        : app()->call([app(PortalController::class), 'home']))->name('dashboard');

    Route::post('portal/leave', [ClientPreviewController::class, 'stop'])->name('portal.leave');

    Route::controller(PortalController::class)->prefix('portal')->name('portal.')->group(function () {
        Route::get('projects/{project}', 'project')->whereNumber('project')->name('projects.show');
        Route::get('projects/{project}/files/{attachment}', 'projectFile')->whereNumber(['project', 'attachment'])->name('projects.files');
        Route::get('invoices/{invoice}', 'invoice')->whereNumber('invoice')->name('invoices.print');
        Route::get('quotations/{quotation}', 'quotation')->whereNumber('quotation')->name('quotations.print');
        Route::get('contracts/{contract}', 'contract')->whereNumber('contract')->name('contracts.print');
        Route::get('contracts/{contract}/files/{attachment}', 'contractFile')->whereNumber(['contract', 'attachment'])->name('contracts.files');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';

Route::post('impersonation/leave', [ImpersonationController::class, 'leave'])
    ->middleware([LogActivity::class, 'auth'])->name('impersonation.leave');
