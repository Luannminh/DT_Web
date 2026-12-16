<?php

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
});
