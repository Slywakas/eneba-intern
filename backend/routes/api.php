<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SearchController;
use App\Services\Pages\Guide;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => [
    'status' => 'ok',
    'database' => 'SQLite '.DB::scalar('select sqlite_version()'),
]);

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{slug}', [ProductController::class, 'show']);

Route::get('/search/suggestions', [SearchController::class, 'suggestions']);

Route::get('/guide', fn (Guide $guide) => ['data' => $guide->html()]);

Route::get('/home', [HomeController::class, 'index']);
Route::get('/home/{key}', [HomeController::class, 'show']);

Route::middleware('session')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    // Slows down password guessing: 10 attempts a minute from one address.
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
    });
    Route::get('/cart', [CartController::class, 'show']);

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/account', [AccountController::class, 'show']);
        Route::get('/account/sessions', [AccountController::class, 'sessions']);
        Route::delete('/account/sessions', [AccountController::class, 'endOtherSessions']);
        Route::get('/account/referrals', [AccountController::class, 'referrals']);
        // These check the current password, so guessing it is slowed down here too.
        Route::middleware('throttle:10,1')->group(function () {
            Route::patch('/account', [AccountController::class, 'update']);
            Route::put('/account/password', [AccountController::class, 'updatePassword']);
            Route::delete('/account', [AccountController::class, 'destroy']);
        });

        Route::get('/orders', [OrderController::class, 'index']);
        Route::post('/orders', [OrderController::class, 'store']);
        Route::get('/orders/{number}', [OrderController::class, 'show']);
        Route::post('/orders/{number}/payment', [OrderController::class, 'pay']);
    });
});
