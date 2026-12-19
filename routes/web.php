<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ListController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImportController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\PublicController;
use App\Support\PantryList;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'show'])->name('public');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('admin.guest')->group(function (): void {
        Route::get('login', [LoginController::class, 'show'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->name('login.store');
    });

    Route::middleware('admin')->group(function (): void {
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
        Route::get('/', DashboardController::class)->name('home');

        Route::post('products/import/preview', [ProductImportController::class, 'preview'])->name('products.import.preview');
        Route::post('products/import', [ProductImportController::class, 'store'])->name('products.import.store');
        Route::resource('products', ProductController::class)->only(['index', 'store', 'update', 'destroy']);

        // The two lists share one controller and one page.
        Route::get('needs', [ListController::class, 'show'])->defaults('list', PantryList::Need->value)->name('needs');
        Route::get('dont-need', [ListController::class, 'show'])->defaults('list', PantryList::DontNeed->value)->name('dont-need');
        Route::post('lists/{list}/items', [ListController::class, 'store'])->name('lists.items.store');
        Route::patch('list-items/{item}', [ListController::class, 'update'])->name('list-items.update');
        Route::delete('list-items/{item}', [ListController::class, 'destroy'])->name('list-items.destroy');

        Route::get('schedule', [ScheduleController::class, 'index'])->name('schedule');
        Route::put('schedule/weekly', [ScheduleController::class, 'updateWeekly'])->name('schedule.weekly.update');
        Route::post('schedule/overrides', [ScheduleController::class, 'storeOverride'])->name('schedule.overrides.store');
        Route::delete('schedule/overrides/{override}', [ScheduleController::class, 'destroyOverride'])->name('schedule.overrides.destroy');

        Route::get('settings', [SettingsController::class, 'edit'])->name('settings');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
    });
});
