<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\WalletController;
use App\Http\Controllers\Api\TransactionsController;


Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
	Route::get('wallet', [WalletController::class, 'index']);
	Route::post('wallet/add', [WalletController::class, 'add']);
	Route::post('wallet/deduct', [WalletController::class, 'deduct']);
	Route::post('wallet/transfer', [WalletController::class, 'transfer']);
	Route::get('transactions', [TransactionsController::class, 'index']);
	Route::post('logout', [AuthController::class, 'logout']);
});

if (app()->environment('local')) {
	Route::get('debug/wallets', function () {
		$walletCount = \App\Models\Wallet::count();
		$userCount = \App\Models\User::count();
		dd(['wallets' => $walletCount, 'users' => $userCount]);
	});
}

