<?php

use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\ShoppingController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::view('/', 'app');
Route::view('/san-pham', 'app');
Route::get('/san-pham/{slug}', function (string $slug) {
    $exists = DB::table('san_pham')
        ->where('duong_dan', $slug)
        ->where('dang_hoat_dong', true)
        ->exists();

    return response()->view('app', status: $exists ? 200 : 404);
});

Route::prefix('api/cua-hang')->group(function () {
    Route::get('gio-hang', [ShoppingController::class, 'show'])->block();
    Route::match(['post', 'patch', 'delete'], 'gio-hang', [ShoppingController::class, 'change'])->block();
    Route::post('dang-nhap/otp', [CustomerController::class, 'sendCode'])->middleware('throttle:5,1,shop-login-otp-')->block();
    Route::post('dang-nhap', [CustomerController::class, 'login'])->middleware('throttle:12,1,shop-login-')->block();
    Route::post('dang-xuat', [CustomerController::class, 'logout'])->block();
    Route::get('tai-khoan', [CustomerController::class, 'profile'])->block();
    Route::patch('tai-khoan', [CustomerController::class, 'updateProfile'])->block();
    Route::post('dia-chi', [CustomerController::class, 'address'])->block();
    Route::match(['patch', 'delete'], 'dia-chi/{id}', [CustomerController::class, 'address'])->whereNumber('id')->block();
});
