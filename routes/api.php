<?php

use App\Http\Controllers\Api\AdminCatalogController;
use App\Http\Controllers\Api\AdminAttributeController;
use App\Http\Controllers\Api\AdminProductImageController;
use App\Http\Controllers\Api\AdminTaxonomyController;
use App\Http\Controllers\Api\AdminTaxonomyMediaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogTaxonomyController;
use App\Http\Controllers\Api\CustomerAccountController;
use App\Http\Controllers\Api\CustomerReturnController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\OtpController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) { return $request->user(); })->middleware('auth:sanctum');
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);
Route::get('/categories', [CatalogTaxonomyController::class, 'categories']);
Route::get('/brands', [CatalogTaxonomyController::class, 'brands']);
Route::post('/auth/otp/request', [OtpController::class, 'requestCode'])->middleware('throttle:5,1');
Route::post('/auth/otp/verify', [OtpController::class, 'verify'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/addresses', [CustomerAccountController::class, 'addresses']);
    Route::post('/addresses', [CustomerAccountController::class, 'storeAddress']);
    Route::put('/addresses/{id}', [CustomerAccountController::class, 'updateAddress']);
    Route::delete('/addresses/{id}', [CustomerAccountController::class, 'destroyAddress']);
    Route::patch('/addresses/{id}/default', [CustomerAccountController::class, 'setDefaultAddress']);
    Route::post('/checkout', [CheckoutController::class, 'store']);
    Route::post('/orders/{orderId}/payment', [PaymentController::class, 'initiate']);
    Route::get('/orders/{orderId}/payment-status', [PaymentController::class, 'status']);
    Route::get('/orders', [CustomerAccountController::class, 'orders']);
    Route::get('/orders/{id}', [CustomerAccountController::class, 'showOrder']);
    Route::post('/orders/{id}/cancel', [CustomerAccountController::class, 'cancelOrder']);
    Route::get('/returns', [CustomerReturnController::class, 'index']);
    Route::post('/orders/{orderId}/returns', [CustomerReturnController::class, 'store']);
    Route::get('/returns/{id}', [CustomerReturnController::class, 'show']);
});

Route::post('/payments/mellat/callback', [PaymentController::class, 'callback'])->name('payments.mellat.callback');

Route::middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::post('/products', [ProductController::class, 'store']);
    Route::put('/products/{id}', [ProductController::class, 'update']);
    Route::patch('/products/{id}', [ProductController::class, 'update']);
    Route::delete('/products/{id}', [ProductController::class, 'destroy']);
    Route::prefix('admin')->group(function () {
        Route::get('/categories', [AdminTaxonomyController::class, 'categories']);
        Route::post('/categories', [AdminTaxonomyController::class, 'storeCategory']);
        Route::put('/categories/{id}', [AdminTaxonomyController::class, 'updateCategory']);
        Route::delete('/categories/{id}', [AdminTaxonomyController::class, 'destroyCategory']);
        Route::post('/categories/{id}/image', [AdminTaxonomyMediaController::class, 'uploadCategoryImage']);
        Route::delete('/categories/{id}/image', [AdminTaxonomyMediaController::class, 'deleteCategoryImage']);
        Route::get('/brands', [AdminTaxonomyController::class, 'brands']);
        Route::post('/brands', [AdminTaxonomyController::class, 'storeBrand']);
        Route::put('/brands/{id}', [AdminTaxonomyController::class, 'updateBrand']);
        Route::delete('/brands/{id}', [AdminTaxonomyController::class, 'destroyBrand']);
        Route::post('/brands/{id}/logo', [AdminTaxonomyMediaController::class, 'uploadBrandLogo']);
        Route::delete('/brands/{id}/logo', [AdminTaxonomyMediaController::class, 'deleteBrandLogo']);
        Route::post('/products/{productId}/images', [AdminProductImageController::class, 'store']);
        Route::put('/products/{productId}/images/order', [AdminProductImageController::class, 'reorder']);
        Route::patch('/products/{productId}/images/{imageId}', [AdminProductImageController::class, 'update']);
        Route::delete('/products/{productId}/images/{imageId}', [AdminProductImageController::class, 'destroy']);
        Route::get('/attributes', [AdminAttributeController::class, 'index']);
        Route::post('/attributes', [AdminAttributeController::class, 'store']);
        Route::put('/attributes/{id}', [AdminAttributeController::class, 'update']);
        Route::post('/products', [AdminCatalogController::class, 'store']);
        Route::put('/products/{id}', [AdminCatalogController::class, 'update']);
        Route::post('/variants/{variantId}/inventory-adjustments', [AdminCatalogController::class, 'adjustInventory']);
    });
});
