<?php

use App\Http\Controllers\ContractController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\VendorController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/vendors');
});

Route::get('/language/{locale}', function ($locale) {
    if (in_array($locale, ['en', 'ar'])) {
        session()->put('locale', $locale);
    }
    return back();
});

Route::middleware('auth')->group(function () {
    Route::resource('vendors', VendorController::class)
        ->only(['index', 'store', 'update', 'destroy']);

    Route::resource('items', ItemController::class)
        ->only(['index', 'store', 'update', 'destroy']);

    Route::resource('contracts', ContractController::class)
        ->only(['index', 'show', 'store', 'update', 'destroy']);
});
