<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RecurringRuleController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransferController;
use App\Http\Controllers\WalletController;
use App\Http\Middleware\RunDueRecurring;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware(['auth:sanctum', RunDueRecurring::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::apiResource('wallets', WalletController::class)->except('show');
    Route::apiResource('categories', CategoryController::class)->except('show');
    Route::apiResource('transactions', TransactionController::class)->except('show');
    Route::apiResource('transfers', TransferController::class)->except('show');

    Route::get('/budgets', [BudgetController::class, 'index']);
    Route::put('/budgets', [BudgetController::class, 'upsert']);
    Route::delete('/budgets/{budget}', [BudgetController::class, 'destroy']);

    Route::apiResource('recurring-rules', RecurringRuleController::class)->except('show')->parameters(['recurring-rules' => 'rule']);
    Route::patch('/recurring-rules/{rule}/toggle', [RecurringRuleController::class, 'toggle']);

    Route::get('/dashboard', DashboardController::class);
    Route::get('/reports', ReportController::class);
});
