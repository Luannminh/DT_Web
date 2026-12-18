<?php

use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\ShoppingController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::view('/', 'app');
Route::view('/san-pham', 'app');
Route::view('/gio-hang', 'app');
Route::view('/dat-hang', 'app');
Route::view('/dang-nhap', 'app');
Route::view('/tai-khoan', 'app');
Route::view('/don-hang/{code}', 'app');
Route::view('/dat-hang/thanh-cong/{code}', 'app');
Route::view('/admin/{page?}', 'app')->where('page', 'dang-nhap|danh-muc|san-pham|bien-the|hinh-anh|lo-hang|don-hang|hoa-don');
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
    Route::post('dat-hang/bao-gia', [CheckoutController::class, 'quote'])->block();
    Route::post('dat-hang/otp', [CheckoutController::class, 'sendCode'])->middleware('throttle:5,1,shop-checkout-otp-')->block();
    Route::post('dat-hang', [CheckoutController::class, 'place'])->middleware('throttle:15,1,shop-checkout-')->block();
    Route::post('tra-cuu-don-hang/otp', [CheckoutController::class, 'sendLookupCode'])->middleware('throttle:5,1,shop-order-lookup-otp-')->block();
    Route::post('tra-cuu-don-hang/xac-minh', [CheckoutController::class, 'verifyLookupCode'])->middleware('throttle:12,1,shop-order-lookup-verify-')->block();
    Route::get('tra-cuu-don-hang', [CheckoutController::class, 'lookupOrders'])->block();
    Route::get('don-hang', [CheckoutController::class, 'index'])->block();
    Route::get('don-hang/{code}', [CheckoutController::class, 'show'])->where('code', '[A-Za-z0-9_-]+')->block();
});
