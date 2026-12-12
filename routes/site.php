<?php

use App\Http\Controllers\Site\EnquiryController;
use App\Http\Controllers\Site\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'home'])->name('home');

Route::name('site.')->group(function () {
    Route::get('about', [SiteController::class, 'about'])->name('about');
    Route::get('services', [SiteController::class, 'services'])->name('services.index');
    Route::get('services/{slug}', [SiteController::class, 'service'])->name('services.show');
    Route::get('portfolio', [SiteController::class, 'portfolio'])->name('portfolio.index');
    Route::get('portfolio/{slug}', [SiteController::class, 'project'])->name('portfolio.show');
    Route::get('technologies', [SiteController::class, 'technologies'])->name('technologies');
    Route::get('pages/{slug}', [SiteController::class, 'page'])->name('pages.show');

    Route::get('contact', [EnquiryController::class, 'contact'])->name('contact');
    Route::get('request-project', [EnquiryController::class, 'request'])->name('request');

    Route::middleware('throttle:public-forms')->group(function () {
        Route::post('contact', [EnquiryController::class, 'storeMessage'])->name('contact.store');
        Route::post('request-project', [EnquiryController::class, 'storeLead'])->name('request.store');
    });
});
