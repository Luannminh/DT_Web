<?php

use Illuminate\Support\Facades\Route;

$storefront = function (?string $slug = null) {
    $status = 200;
    if ($slug !== null) {
        $products = json_decode(file_get_contents(resource_path('js/mocks/products.json')), true, flags: JSON_THROW_ON_ERROR);
        $status = in_array($slug, array_column($products, 'slug'), true) ? 200 : 404;
    }

    $operations = json_decode(file_get_contents(resource_path('js/mocks/operations.json')), true, flags: JSON_THROW_ON_ERROR);
    $deliveredOrders = [];
    foreach ($operations['don_hang'] as $order) {
        if ($order['trang_thai'] === 'DELIVERED') {
            $deliveredOrders[$order['id']] = true;
        }
    }

    $soldByVariant = [];
    foreach ($operations['chi_tiet_don_hang'] as $item) {
        if (isset($deliveredOrders[$item['id_don_hang']])) {
            $variantId = $item['id_bien_the'];
            $soldByVariant[$variantId] = ($soldByVariant[$variantId] ?? 0)
                + $item['so_luong'] * $item['so_luong_quy_doi'];
        }
    }

    return response()->view('app', compact('soldByVariant'), $status);
};

Route::get('/', $storefront);
Route::get('/san-pham', $storefront);
Route::get('/san-pham/{slug}', $storefront);
