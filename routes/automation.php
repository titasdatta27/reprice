<?php

use App\Http\Controllers\AmazonAutomationController;
use App\Http\Controllers\EbayAutomationController;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'automation', 'middleware' => ['auth', 'web']], function () {
    Route::get('/ebay', [EbayAutomationController::class, 'index']);
    Route::get('/amazon', [AmazonAutomationController::class, 'index']);
});
