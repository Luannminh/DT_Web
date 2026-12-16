<?php

namespace App\Http\Controllers\Api;

use App\Services\StoreCart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShoppingController
{
    public function show(Request $request, StoreCart $cart): array
    {
        $customer = $cart->customer($request);

        return ['customer' => $customer, 'items' => $cart->present($cart->storedItems($request, $customer))->values()];
    }

    public function change(Request $request, StoreCart $cart): array
    {
        $data = $request->validate([
            'variant_id' => 'required|integer|min:1',
            'unit' => 'required|in:LE,THUNG',
            'quantity' => $request->isMethod('DELETE') ? 'missing' : 'required|integer|between:1,9999',
        ]);
        $customer = $cart->customer($request);

        return DB::transaction(function () use ($request, $cart, $customer, $data) {
            $cartId = $customer ? $cart->cartId($customer->id) : null;
            $items = $cart->storedItems($request, $customer, $cartId);
            $key = $data['variant_id'].':'.$data['unit'];
            if (! $request->isMethod('POST')) {
                abort_unless($items->has($key), 404, 'Sản phẩm không còn trong giỏ hàng.');
            }

            $data['quantity'] = ($data['quantity'] ?? 0) + ($request->isMethod('POST') ? ($items[$key]['quantity'] ?? 0) : 0);
            if ($data['quantity'] > 0) {
                $cart->checkStock($cart->present(collect([$data])));
            }
            $cart->write($request, $customer, $cartId, $data);

            return $this->show($request, $cart);
        });
    }
}
