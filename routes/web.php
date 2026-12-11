<?php

use App\Http\Controllers\Auth\SocialiteController;
use App\Http\Controllers\BatchController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CompanyUserController;
use App\Http\Controllers\CompanyViewController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InvoiceApprovalController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\InvoiceReceivingController;
use App\Http\Controllers\InvoiceReviewController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ReviewCenterController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorController;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect('/dashboard');
});

Route::get('/language/{locale}', function ($locale) {
    if (in_array($locale, SetLocale::SUPPORTED, true)) {
        session()->put('locale', $locale);
        cookie()->queue(cookie()->forever('locale', $locale));
    }
    return back();
});

Route::get('/auth/google', [SocialiteController::class, 'redirect'])->name('google.login');
Route::get('/auth/google/callback', [SocialiteController::class, 'callback']);

// `{member}` is a user reached through their company, never on their own.
Route::bind('member', fn (string $id, $route) => User::where('company_id', $route->originalParameter('company'))->findOrFail($id));

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/profile/settings', function () {
        return Inertia::render('Profile/Settings');
    })->name('profile.settings');
});

// ── Platform (super admin): companies and their users, no company data ──
Route::middleware(['auth', 'verified', 'can:manage-platform'])->group(function () {
    Route::get('/companies', [CompanyController::class, 'index'])->name('companies.index');
    Route::post('/companies', [CompanyController::class, 'store'])->name('companies.store');
    Route::post('/companies/{company}/view', [CompanyViewController::class, 'store'])
        ->whereNumber('company')->name('companies.view');
    Route::delete('/company-view', [CompanyViewController::class, 'destroy'])->name('companies.leave');

    Route::prefix('/companies/{company}/users')->whereNumber(['company', 'member'])->group(function () {
        Route::get('/', [CompanyUserController::class, 'index'])->name('companies.users.index');
        Route::post('/', [CompanyUserController::class, 'store'])->name('companies.users.store');
        Route::put('/{member}', [CompanyUserController::class, 'update'])->name('companies.users.update');
        Route::post('/{member}/deactivate', [CompanyUserController::class, 'deactivate'])->name('companies.users.deactivate');
        Route::post('/{member}/activate', [CompanyUserController::class, 'activate'])->name('companies.users.activate');
    });
});

// ── Everything inside a company ──
Route::middleware(['auth', 'verified', 'company'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // ── Employees (admin only) ──
    Route::middleware('can:manage-users')->group(function () {
        Route::resource('users', UserController::class)
            ->only(['index', 'store', 'update']);
        Route::post('/users/{user}/deactivate', [UserController::class, 'deactivate'])
            ->name('users.deactivate');
        Route::post('/users/{user}/activate', [UserController::class, 'activate'])
            ->name('users.activate');
    });

    // ── Vendors, items, contracts: everyone reads, admin and procurement write ──
    Route::resource('vendors', VendorController::class)->only(['index']);
    Route::resource('items', ItemController::class)->only(['index']);
    Route::resource('contracts', ContractController::class)->only(['index', 'show']);

    Route::middleware('can:manage-catalog')->group(function () {
        Route::resource('vendors', VendorController::class)->only(['store', 'update', 'destroy']);
        Route::resource('items', ItemController::class)->only(['store', 'update', 'destroy']);
        Route::resource('contracts', ContractController::class)->only(['store', 'update', 'destroy']);
    });

    Route::resource('invoices', InvoiceController::class)
        ->only(['index', 'store', 'show', 'destroy']);

    Route::post('/invoices/move-batch', [InvoiceController::class, 'moveBatch'])
        ->name('invoices.move_batch');

    // ── Session 14: Batch ──
    Route::resource('batches', BatchController::class)
        ->only(['index', 'show', 'store', 'update', 'destroy']);
    Route::post('/batches/{batch}/archive', [BatchController::class, 'archive'])
        ->name('batches.archive');

    Route::post('/invoices/{invoice}/retry', [InvoiceController::class, 'retry'])
        ->name('invoices.retry');

    // Authenticated file stream (private disk). The only way to read the original.
    Route::get('/invoices/{invoice}/file', [InvoiceController::class, 'file'])
        ->name('invoices.file');

    // ── Session 13: Review Center ──
    Route::get('/review-center', [ReviewCenterController::class, 'index'])
        ->name('review-center.index');
    Route::get('/invoices/{invoice}/review', [InvoiceReviewController::class, 'show'])
        ->name('invoices.review');
    Route::get('/invoices/items/search', [InvoiceReviewController::class, 'searchItems'])
        ->name('invoices.items.search');
    Route::post('/invoices/{invoice}/lines/{line}/confirm-match', [InvoiceReviewController::class, 'confirmMatch'])
        ->name('invoices.lines.confirm_match')
        ->scopeBindings();

    Route::post('/invoices/{invoice}/lines/{line}/unit', [InvoiceReviewController::class, 'chooseUnit'])
        ->name('invoices.lines.unit')
        ->scopeBindings();

    // ── Session 11: approval (financial, no stock effect) ──
    // scopeBindings: {line} must belong to {invoice}, otherwise 404.
    Route::post('/invoices/{invoice}/lines/{line}/approve', [InvoiceApprovalController::class, 'approve'])
        ->name('invoices.lines.approve')
        ->scopeBindings();
    Route::post('/invoices/{invoice}/lines/{line}/hold', [InvoiceApprovalController::class, 'hold'])
        ->name('invoices.lines.hold')
        ->scopeBindings();
    Route::post('/invoices/{invoice}/lines/{line}/reject', [InvoiceApprovalController::class, 'reject'])
        ->name('invoices.lines.reject')
        ->scopeBindings();
    Route::post('/invoices/{invoice}/approve-all-matched', [InvoiceApprovalController::class, 'approveAllMatched'])
        ->name('invoices.approve_all_matched');

    // ── Session 11: receiving (physical, posts to stock) ──
    Route::get('/invoices/{invoice}/receive', [InvoiceReceivingController::class, 'create'])
        ->name('invoices.receive.create');
    Route::post('/invoices/{invoice}/receive', [InvoiceReceivingController::class, 'store'])
        ->name('invoices.receive');

    // ── Session 11: inventory (derived from stock_movements) ──
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/{item}', [InventoryController::class, 'show'])->name('inventory.show');

});
