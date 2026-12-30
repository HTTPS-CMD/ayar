<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\PriceAlertController;
use App\Http\Controllers\Api\PriceController;
use App\Http\Controllers\Api\SellRequestController;
use App\Http\Controllers\Api\ShopController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::middleware('throttle:public-api')->group(function () {
        Route::get('prices', [PriceController::class, 'index']);
        Route::get('prices/{slug}', [PriceController::class, 'show']);
        Route::get('candles/{slug}', [PriceController::class, 'candles']);
        Route::get('calculator', [PriceController::class, 'calculate']);

        Route::get('products', [ShopController::class, 'index']);
        Route::get('products/{slug}', [ShopController::class, 'show']);
        Route::get('brands', [ShopController::class, 'brands']);

        Route::get('posts', [PostController::class, 'index']);
        Route::get('posts/{slug}', [PostController::class, 'show']);
        Route::get('sitemap/posts', [PostController::class, 'sitemap']);
    });

    Route::post('sell-requests', [SellRequestController::class, 'store'])->middleware('throttle:sell-requests');

    Route::middleware('throttle:auth')->group(function () {
        Route::post('auth/otp', [AuthController::class, 'sendCode']);
        Route::post('auth/verify', [AuthController::class, 'verify']);
    });

    Route::match(['get', 'post'], 'payments/callback', [PaymentController::class, 'callback'])->middleware('throttle:public-api');

    Route::middleware(['auth:sanctum', 'throttle:account'])->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::put('me', [AuthController::class, 'update']);
        Route::post('auth/logout', [AuthController::class, 'logout']);

        Route::post('checkout/lock', [CheckoutController::class, 'lock']);
        Route::post('checkout/orders', [CheckoutController::class, 'placeOrder']);

        Route::get('orders', [OrderController::class, 'index']);
        Route::get('orders/{order}', [OrderController::class, 'show']);
        Route::get('orders/{order}/invoice', [OrderController::class, 'invoice']);

        Route::get('alerts', [PriceAlertController::class, 'index']);
        Route::post('alerts', [PriceAlertController::class, 'store']);
        Route::delete('alerts/{alert}', [PriceAlertController::class, 'destroy']);
    });
});
