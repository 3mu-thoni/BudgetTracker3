<?php

use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RecurringRuleController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {

    Route::get('/', DashboardController::class)->name('dashboard');

    /* Transactions */
    Route::resource('transactions', TransactionController::class)
         ->except(['show']);

    /* Budgets */
    Route::resource('budgets', BudgetController::class)
         ->except(['show', 'create', 'edit']);

    /* Recurring rules */
    Route::prefix('recurring')->name('recurring.')->group(function () {
        Route::get('/',                               [RecurringRuleController::class, 'index'])->name('index');
        Route::post('/',                              [RecurringRuleController::class, 'store'])->name('store');
        Route::patch('/{rule}/toggle',                [RecurringRuleController::class, 'toggle'])->name('toggle');
        Route::delete('/{rule}',                      [RecurringRuleController::class, 'destroy'])->name('destroy');
    });

    /* Categories */
    Route::resource('categories', CategoryController::class)->except(['show']);

    /* Reports */
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
});

require __DIR__.'/auth.php';
