<?php

use App\Http\Controllers\Api\PriceController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:public-api')->group(function () {
    Route::get('prices', [PriceController::class, 'index']);
    Route::get('prices/{slug}', [PriceController::class, 'show']);
    Route::get('candles/{slug}', [PriceController::class, 'candles']);
    Route::get('calculator', [PriceController::class, 'calculate']);
});
