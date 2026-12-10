<?php

declare(strict_types=1);

use App\Http\Controllers\Api\TransferAnalyticsController;
use App\Http\Controllers\Api\TransferController;
use App\Http\Controllers\Api\WalletController;
use App\Http\Controllers\Api\WalletTransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/wallets', [WalletController::class, 'index'])->name('api.wallets.index');
Route::get('/wallets/{id}', [WalletController::class, 'show'])->whereNumber('id')->name('api.wallets.show');
Route::get('/wallets/{id}/transactions', [WalletTransactionController::class, 'index'])->whereNumber('id')->name('api.wallets.transactions.index');

Route::get('/transfers/analytics', [TransferAnalyticsController::class, 'index'])->name('api.transfers.analytics');
Route::post('/transfers', [TransferController::class, 'store'])->name('api.transfers.store');
