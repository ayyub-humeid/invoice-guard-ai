<?php

use App\Http\Controllers\ContractController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\Auth\SocialiteController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect('/vendors');
});

Route::get('/language/{locale}', function ($locale) {
    if (in_array($locale, ['en', 'ar'])) {
        session()->put('locale', $locale);
    }
    return back();
});

Route::get('/auth/google', [SocialiteController::class, 'redirect'])->name('google.login');
Route::get('/auth/google/callback', [SocialiteController::class, 'callback']);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('vendors', VendorController::class)
        ->only(['index', 'store', 'update', 'destroy']);

    Route::resource('items', ItemController::class)
        ->only(['index', 'store', 'update', 'destroy']);

    Route::resource('contracts', ContractController::class)
        ->only(['index', 'show', 'store', 'update', 'destroy']);

    Route::resource('invoices', InvoiceController::class)
        ->only(['index', 'store', 'show']);

    Route::post('/invoices/{invoice}/retry', [InvoiceController::class, 'retry'])
        ->name('invoices.retry');

    Route::get('/profile/settings', function () {
        return Inertia::render('Profile/Settings');
    })->name('profile.settings');
});

