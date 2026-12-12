<?php

use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\PreferenceController;
use App\Http\Middleware\LogActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

require __DIR__.'/site.php';

Route::patch('preferences', PreferenceController::class)->name('preferences.update');

Route::middleware(['auth', 'verified', LogActivity::class])->group(function () {
    Route::get('dashboard', fn (Request $request) => $request->user()->isStaff()
        ? redirect()->route('admin.dashboard')
        : Inertia::render('Dashboard'))->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';

Route::post('impersonation/leave', [ImpersonationController::class, 'leave'])
    ->middleware([LogActivity::class, 'auth'])->name('impersonation.leave');
