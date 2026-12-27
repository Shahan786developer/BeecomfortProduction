<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\CashPaymentController;
use App\Http\Controllers\ColorController;
use App\Http\Controllers\CompleteProductionController;
use App\Http\Controllers\CrossCheckReportController;
use App\Http\Controllers\CuttingProductionController;
use App\Http\Controllers\DamageController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\PackingProductionController;
use App\Http\Controllers\ProcessRateController;
use App\Http\Controllers\RuffProductionController;
use App\Http\Controllers\WeeklyReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');

Route::resource('employees', EmployeeController::class)->except(['show']);
Route::resource('articles', ArticleController::class)->except(['show']);
Route::resource('colors', ColorController::class)->except(['show']);
Route::resource('rates', ProcessRateController::class)->except(['show'])->parameters(['rates' => 'rate']);

Route::prefix('cutting')->name('cutting.')->controller(CuttingProductionController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{entry}/print', 'printEntry')->name('print');
    Route::get('/{entry}/edit', 'edit')->name('edit');
    Route::put('/{entry}', 'update')->name('update');
    Route::delete('/{entry}', 'destroy')->name('destroy');
});

Route::prefix('ruff')->name('ruff.')->controller(RuffProductionController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{entry}/print', 'printEntry')->name('print');
    Route::get('/{entry}/edit', 'edit')->name('edit');
    Route::put('/{entry}', 'update')->name('update');
    Route::delete('/{entry}', 'destroy')->name('destroy');
});

Route::prefix('complete')->name('complete.')->controller(CompleteProductionController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{entry}/print', 'printEntry')->name('print');
    Route::get('/{entry}/edit', 'edit')->name('edit');
    Route::put('/{entry}', 'update')->name('update');
    Route::delete('/{entry}', 'destroy')->name('destroy');
});

Route::prefix('packing')->name('packing.')->controller(PackingProductionController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{entry}/print', 'printEntry')->name('print');
    Route::get('/{entry}/edit', 'edit')->name('edit');
    Route::put('/{entry}', 'update')->name('update');
    Route::delete('/{entry}', 'destroy')->name('destroy');
});

Route::resource('damage', DamageController::class)->except(['show'])->parameters(['damage' => 'damage']);

Route::get('reports/weekly', [WeeklyReportController::class, 'index'])->name('reports.weekly');
Route::get('reports/weekly/print', [WeeklyReportController::class, 'print'])->name('reports.weekly.print');
Route::get('reports/cross-check', [CrossCheckReportController::class, 'index'])->name('reports.cross-check');
Route::get('reports/cross-check/print', [CrossCheckReportController::class, 'print'])->name('reports.cross-check.print');

Route::resource('payments', CashPaymentController::class);
Route::get('payments/{payment}/print', [CashPaymentController::class, 'print'])->name('payments.print');

Route::get('ledgers', [LedgerController::class, 'index'])->name('ledgers.index');
Route::get('ledgers/{employee}', [LedgerController::class, 'show'])->name('ledgers.show');
