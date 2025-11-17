<?php

use App\Http\Controllers\AliExpressLmpController;
use App\Http\Controllers\BestBuyLmpController;
use App\Services\MiscService;
use App\Services\EbayApiService;
use App\Services\AmazonApiService;
use App\Services\WalmartApiService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Jobs\FetchAndCreateEbayLmpRow;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\TemuController;
use App\Jobs\FetchAndCreateGoogleLmpRow;
use App\Jobs\FetchAndCreateWalmartLmpRow;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\WalmartController;
use App\Http\Controllers\ShoppingController;
use App\Http\Controllers\LmpMastersController;
use App\Http\Controllers\PricingMasterController;
use App\Http\Controllers\RePricer\DobaController;
use App\Http\Controllers\RePricer\EbayController;
use App\Http\Controllers\SkuMastersDobaController;
use App\Http\Controllers\RePricer\AmazonController;
use App\Http\Controllers\General\ApiStatsController;
use App\Http\Controllers\RePricer\WayfairController;
use App\Http\Controllers\SkuMastersAmazonController;
use App\Http\Controllers\SkuMastersWalmartController;
use App\Http\Controllers\SkuMastersAmazonFbaController;
use App\Http\Controllers\GoogleShoppingProductController;
use App\Http\Controllers\Repricer\GoogleRepricerController;
use App\Http\Controllers\Promotions\EbayPromotionsController;
use App\Http\Controllers\ReverbLmpController;
use App\Http\Controllers\SheinLmpController;
use App\Http\Controllers\SkuMasters\EbayController as SkuMastersEbayController;
use App\Http\Controllers\TiktokLmpController;
use App\Jobs\FetchAndCreateBbLmpRow;

include __DIR__ . "/automation.php";

Route::get('/', function () {
    // $job = new FetchAndCreateBbLmpRow("1/4M-3/8M Camera Screw 5Pcs", "eyJlaSI6InNJOENhZHlTRXFLV3dia1B2Wm56MFFvIiwicHJvZHVjdGlkIjoiIiwiY2F0YWxvZ2lkIjoiMTgzNTE0NzAxMTkzMzUzMzE4MTUiLCJoZWFkbGluZU9mZmVyRG9jaWQiOiI3OTAwNzM3NTkzMTk2NTI3NjU0IiwiaW1hZ2VEb2NpZCI6Ijc2MzUxMTA3NTEzMDI2NjU5NjEiLCJyZHMiOiJQQ18yMjYzOTgyMDU3MjYzMTE4ODMxfFBST0RfUENfMjI2Mzk4MjA1NzI2MzExODgzMSIsInF1ZXJ5IjoiQmVzdGJ1eStQaWFubytCZW5jaCIsImdwY2lkIjoiMjI2Mzk4MjA1NzI2MzExODgzMSIsIm1pZCI6IjU3NjQ2MjM4MDQ0NTUwMTQ2NCIsInB2dCI6ImhnIiwidXVsZSI6IncrQ0FJUUlDSU5WVzVwZEdWa0lGTjBZWFJsY3ciLCJnbCI6InVzIiwiaGwiOiJlbiJ9");
    // $data = $job->handle();
    // dd($data);
    return view('auth.login');
});

Auth::routes();

Route::get('missing-epids', [ApiStatsController::class, 'getMissingEpids']);
Route::get('get-metrics-for-sprice', [LmpMastersController::class, 'getMetricsForSprice']);
Route::get('auth/google', [GoogleController::class, 'redirectToGoogle'])->name('google.login');
Route::get('auth/google/callback', [GoogleController::class, 'handleGoogleCallback']);


Route::group(['middleware' => ['auth', 'web']], function () {

    Route::get('/dashboard', function () {
        return view('dashboard');
    });

    Route::get('/api/stats', [ApiStatsController::class, 'getStats'])->name('api.stats');

    Route::group(['prefix' => 'select-products'], function () {
        Route::group(['prefix' => 'shopping'], function () {
            Route::get('/', [GoogleShoppingProductController::class, 'index']);
            Route::post('/listProducts', [GoogleShoppingProductController::class, 'listProducts'])->name('shopping.listProducts');
            Route::post('/addToCompare', [GoogleShoppingProductController::class, 'addToCompare'])->name('shopping.addToCompare');
        });
        Route::group(['prefix' => 'walmart'], function () {
            Route::get('/', [WalmartController::class, 'searchPage']);
            Route::post('/listProducts', [WalmartController::class, 'listProducts'])->name('walmart.listProducts');
            Route::post('/addToCompare', [WalmartController::class, 'addToCompare'])->name('walmart.addToCompare');
        });
        Route::group(['prefix' => 'amazon'], function () {
            Route::get('/', [AmazonController::class, 'searchPage']);
            Route::post('/listProducts', [AmazonController::class, 'listProducts'])->name('amazon.listProducts');
            Route::post('/addToCompare', [AmazonController::class, 'addToCompare'])->name('amazon.addToCompare');
        });
        Route::group(['prefix' => 'ebay'], function () {
            Route::get('/', [EbayController::class, 'searchPage']);
            Route::post('/listProducts', [EbayController::class, 'listProducts'])->name('ebay.listProducts');
            Route::post('/addToCompare', [EbayController::class, 'addToCompare'])->name('ebay.addToCompare');
        });
    });

    Route::group(['prefix' => 'lmp-master'], function () {
        Route::get('/', [LmpMastersController::class, 'index']);
        Route::get('/all', [LmpMastersController::class, 'all'])->name('masters.all');
        Route::post('/updPrice', [LmpMastersController::class, 'updPrice'])->name('lmpMaster.updPrice');
    });

    Route::group(['prefix' => 'pricing-master'], function () {
        Route::get('/', [PricingMasterController::class, 'index']);
    });

    Route::group(['prefix' => 'sku-masters'], function () {
        // sku-masters/ebay - All Routes are here related to SKU epID Masters

        Route::group(['prefix' => 'walmart'], function () {
            Route::get('/', [SkuMastersWalmartController::class, 'index']);
            Route::get('/edit/{id}', [SkuMastersWalmartController::class, 'edit']);
            Route::post('/store', [SkuMastersWalmartController::class, 'store']);
            Route::delete('/delete/{id}', [SkuMastersWalmartController::class, 'delete']);
        });


        Route::group(['prefix' => 'ebay'], function () {
            Route::get('/', [SkuMastersEbayController::class, 'index']);
            Route::get('/edit/{id}', [SkuMastersEbayController::class, 'edit']);
            Route::post('/store', [SkuMastersEbayController::class, 'store']);
            Route::delete('/delete/{id}', [SkuMastersEbayController::class, 'delete']);
        });

        // sku-masters/amazon - All Routes are here related to SKU epID Masters
        Route::group(['prefix' => 'amazon'], function () {
            Route::get('/', [SkuMastersAmazonController::class, 'index']);
            Route::get('/edit/{id}', [SkuMastersAmazonController::class, 'edit']);
            Route::post('/store', [SkuMastersAmazonController::class, 'store']);
            Route::delete('/delete/{id}', [SkuMastersAmazonController::class, 'delete']);
        });

        // sku-masters/amazon-fba - All Routes are here related to SKU epID Masters
        Route::group(['prefix' => 'amazon-fba'], function () {
            Route::get('/', [SkuMastersAmazonFbaController::class, 'index']);
            Route::get('/edit/{id}', [SkuMastersAmazonFbaController::class, 'edit']);
            Route::post('/store', [SkuMastersAmazonFbaController::class, 'store']);
            Route::delete('/delete/{id}', [SkuMastersAmazonFbaController::class, 'delete']);
        });

        Route::group(['prefix' => 'doba'], function () {
            Route::get('/', [SkuMastersDobaController::class, 'index']);
            Route::get('/edit/{id}', [SkuMastersDobaController::class, 'edit']);
            Route::post('/store', [SkuMastersDobaController::class, 'store']);
            Route::delete('/delete/{id}', [SkuMastersDobaController::class, 'delete']);
        });
    });


    Route::group(['prefix' => 'repricer'], function () {

        Route::group(['prefix' => 'ebay'], function () {
            Route::get('/manual', [EbayController::class, 'manual']);
            Route::get('/', [EbayController::class, 'index']);
            Route::post('/search', [EbayController::class, 'search'])->name('ebay.search');
            Route::post('/updPrice', [EbayController::class, 'updPrice'])->name('ebay.updPrice');
            Route::get('/list-lmps', [EbayController::class, 'listLMPs'])->name('ebay.listLMPs');
            Route::delete('/delete', [EbayController::class, 'deleteLMP'])->name('ebay.deleteLMP');
        });

        Route::group(['prefix' => 'amazon'], function () {
            Route::get('/', [AmazonController::class, 'index']);
            Route::post('/search', [AmazonController::class, 'search'])->name('amazon.search');
            Route::post('/updPrice', [AmazonController::class, 'updPrice'])->name('amazon.updPrice');
            Route::get('/list-lmps', [AmazonController::class, 'listLMPs'])->name('amazon.listLMPs');
            Route::delete('/delete', [AmazonController::class, 'deleteLMP'])->name('amazon.deleteLMP');
        });

        Route::group(['prefix' => 'doba'], function () {
            Route::get('/', [DobaController::class, 'index'])->name('doba.index');
            Route::get('/sync', [DobaController::class, 'sync']);
            Route::post('/updPrice', [DobaController::class, 'updPrice'])->name('doba.updPrice');
            Route::post('/addItem', [DobaController::class, 'addItem'])->name('doba.addItem');
            Route::get('/list-lmps', [DobaController::class, 'listLMPs'])->name('doba.listLMPs');
            Route::delete('/delete/{id}', [DobaController::class, 'deleteLMP'])->name('doba.deleteLMP');
        });

        Route::group(['prefix' => 'wayfair'], function () {
            Route::get('/', [WayfairController::class, 'index'])->name('wayfair.index');
            Route::get('/sync', [WayfairController::class, 'sync']);
            Route::post('/updPrice', [WayfairController::class, 'updPrice'])->name('wayfair.updPrice');
            Route::post('/addItem', [WayfairController::class, 'addItem'])->name('wayfair.addItem');
            Route::get('/list-lmps', [WayfairController::class, 'listLMPs'])->name('wayfair.listLMPs');
            Route::delete('/delete/{id}', [WayfairController::class, 'deleteLMP'])->name('wayfair.deleteLMP');
        });

        Route::group(['prefix' => 'walmart'], function () {
            Route::get('/', [WalmartController::class, 'index'])->name('walmart.index');
            Route::get('/sync', [WalmartController::class, 'sync']);
            Route::post('/updPrice', [WalmartController::class, 'updPrice'])->name('walmart.updPrice');
            Route::post('/addItem', [WalmartController::class, 'addItem'])->name('walmart.addItem');
            Route::get('/list-lmps', [WalmartController::class, 'listLMPs'])->name('walmart.listLMPs');
            Route::delete('/delete/{id}', [WalmartController::class, 'deleteLMP'])->name('walmart.deleteLMP');
        });

        Route::group(['prefix' => 'shopping'], function () {
            Route::get('/', [ShoppingController::class, 'index'])->name('shopping.index');
            // Route::get('/sync', [WayfairController::class, 'sync']);
            Route::post('/updPrice', [WayfairController::class, 'updPrice'])->name('shopping.updPrice');
            // Route::post('/addItem', [WayfairController::class, 'addItem'])->name('wayfair.addItem');
            Route::get('/list-lmps', [ShoppingController::class, 'listLMPs'])->name('shopping.listLMPs');
            Route::delete('/delete/{id}', [ShoppingController::class, 'deleteLMP'])->name('shopping.deleteLMP');
        });
        Route::group(['prefix' => 'temu'], function () {
            Route::get('/', [TemuController::class, 'index'])->name('temu.index');
            // Route::get('/sync', [WayfairController::class, 'sync']);
            Route::post('/updPrice', [TemuController::class, 'updPrice'])->name('temu.updPrice');
            // Route::post('/addItem', [WayfairController::class, 'addItem'])->name('wayfair.addItem');
            Route::get('/list-lmps', [TemuController::class, 'listLMPs'])->name('temu.listLMPs');
            Route::delete('/delete/{id}', [TemuController::class, 'deleteLMP'])->name('temu.deleteLMP');
        });

        Route::group(['prefix' => 'bestbuy'], function () {
            Route::get('/', [BestBuyLmpController::class, 'index'])->name('bb.index');
            Route::post('/updPrice', [BestBuyLmpController::class, 'updPrice'])->name('bb.updPrice');
            Route::get('/list-lmps', [BestBuyLmpController::class, 'listLMPs'])->name('bb.listLMPs');
            Route::delete('/delete/{id}', [BestBuyLmpController::class, 'deleteLMP'])->name('bb.deleteLMP');
        });

        Route::group(['prefix' => 'aliexpress'], function () {
            Route::get('/', [AliExpressLmpController::class, 'index'])->name('aliex.index');
            Route::post('/updPrice', [AliExpressLmpController::class, 'updPrice'])->name('aliex.updPrice');
            Route::get('/list-lmps', [AliExpressLmpController::class, 'listLMPs'])->name('aliex.listLMPs');
            Route::delete('/delete/{id}', [AliExpressLmpController::class, 'deleteLMP'])->name('aliex.deleteLMP');
        });

        Route::group(['prefix' => 'tiktok'], function () {
            Route::get('/', [TiktokLmpController::class, 'index'])->name('tiktok.index');
            Route::post('/updPrice', [TiktokLmpController::class, 'updPrice'])->name('tiktok.updPrice');
            Route::get('/list-lmps', [TiktokLmpController::class, 'listLMPs'])->name('tiktok.listLMPs');
            Route::delete('/delete/{id}', [TiktokLmpController::class, 'deleteLMP'])->name('tiktok.deleteLMP');
        });

        Route::group(['prefix' => 'reverb'], function () {
            Route::get('/', [ReverbLmpController::class, 'index'])->name('reverb.index');
            Route::post('/updPrice', [ReverbLmpController::class, 'updPrice'])->name('reverb.updPrice');
            Route::get('/list-lmps', [ReverbLmpController::class, 'listLMPs'])->name('reverb.listLMPs');
            Route::delete('/delete/{id}', [ReverbLmpController::class, 'deleteLMP'])->name('reverb.deleteLMP');
        });
    });
});

Route::group(['middleware' => ['auth', 'web'], 'prefix' => 'promotions'], function () {
    Route::resource('ebay', EbayPromotionsController::class);
});
