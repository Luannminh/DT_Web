<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Admin\AuthenticationController;
use App\Http\Controllers\Api\ProductCatalogController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Middleware\RequireAdministrator;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/health', function () {
    return response()->json([
        'status' => true,
        'message' => 'API is running'
    ]);
});

Route::get('/san-pham', [ProductCatalogController::class, 'index']);
Route::get('/san-pham/{productId}', [ProductCatalogController::class, 'show'])->whereNumber('productId');
Route::get('/san-pham/{productId}/danh-gia', [ProductCatalogController::class, 'reviews'])->whereNumber('productId');
Route::apiResource('products', ProductController::class);

Route::prefix('admin')->group(function () {
    Route::post('login', [AuthenticationController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware(RequireAdministrator::class)->group(function () {
        Route::get('me', [AuthenticationController::class, 'me']);
        Route::post('logout', [AuthenticationController::class, 'logout']);
    });
});
