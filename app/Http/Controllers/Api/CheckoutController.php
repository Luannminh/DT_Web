<?php

namespace App\Http\Controllers\Api;

use App\Services\StoreCart;
use App\Services\StoreOtp;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutController
{
    private const LOOKUP_OTP = 'order-lookup';

    private const LOOKUP_ACCESS_SECONDS = 900;

    public function quote(Request $request, StoreCart $cart): array
    {
        $keys = $request->validate($this->selectionRules())['items'];
        $items = $this->selection($cart->storedItems($request, $cart->customer($request)), $keys);

        return $this->summary($cart->present($items));
    }

    public function sendCode(Request $request, StoreOtp $otp, StoreCart $cart)
    {
        $data = $request->validate($this->deliveryRules() + $this->selectionRules());
        abort_if($cart->customer($request) !== null, 409, 'Phiên khách hàng đã được xác thực.');
        $items = $this->selection($cart->storedItems($request, null), $data['items']);
        $cart->checkStock($cart->present($items));

        return response()->json($otp->issue($request, 'checkout', $data['phone']))->header('Cache-Control', 'no-store');
    }

    public function place(Request $request, StoreCart $cart, StoreOtp $otp)
    {
        $data = $request->validate($this->deliveryRules() + $this->selectionRules() + [
            'shipping' => 'required|in:standard,express',
            'payment' => 'required|in:COD',
            'otp' => 'nullable|digits:6',
            'request_id' => 'required|uuid',
            'expected_total' => 'required|integer|min:0',
        ]);
        $customer = $cart->customer($request);
        $actor = $customer ? 'customer:'.$customer->id : 'guest:'.$request->session()->getId();
        $code = 'DH'.strtoupper(substr(hash_hmac('sha256', $actor.'|'.$data['request_id'], config('app.key')), 0, 24));
        $order = DB::transaction(function () use ($request, $data, $cart, $otp, $customer, $code) {
            $cartId = $customer ? $cart->cartId($customer->id) : null;
            $orders = DB::table('don_hang')->where('ma_don_hang', $code);
            if ($existing = $orders->first($this->orderFields())) {
                return $existing;
            }
            if ($customer === null) {
                $otp->verify($request, 'checkout', $data['phone'], $data['otp'] ?? null);
            }

            $stored = $this->selection($cart->storedItems($request, $customer, $cartId), $data['items']);
            $lines = $cart->present($stored, lock: true);
            $cart->checkStock($lines);
            $summary = $this->summary($lines);
            $shipping = $summary['shipping'][$data['shipping']] ?? null;
            if ($shipping === null || $summary['subtotal'] + $shipping !== (int) $data['expected_total']) {
                throw ValidationException::withMessages(['expected_total' => 'Giá hoặc phí giao hàng đã thay đổi. Vui lòng kiểm tra lại.']);
            }

            $orderId = DB::table('don_hang')->insertGetId([
                'ma_don_hang' => $code,
                'id_khach_hang' => $customer?->id,
                'ten_khach_hang' => $data['name'],
                'sdt_khach_hang' => $data['phone'],
                'email_khach_hang' => $data['email'] ?? null,
                'dia_chi_giao_hang' => $data['address'],
                'tien_hang' => $summary['subtotal'],
                'phi_van_chuyen' => $shipping,
                'phuong_thuc_thanh_toan' => 'COD',
            ]);
            foreach ($lines->groupBy('variant_id') as $variantId => $group) {
                $quantity = $group->sum(fn ($line) => $line['quantity'] * $line['factor']);
                $this->allocateStock($orderId, $variantId, $quantity);
            }
            foreach ($lines as $line) {
                DB::table('chi_tiet_don_hang')->insert([
                    'id_don_hang' => $orderId, 'id_bien_the' => $line['variant_id'],
                    'ten_san_pham' => $line['name'], 'ten_bien_the' => $line['variant'],
                    'ma_sku' => $line['sku'], 'don_vi_tinh' => $line['label'],
                    'so_luong' => $line['quantity'], 'don_gia' => $line['price'],
                    'so_luong_quy_doi' => $line['factor'],
                ]);
            }
            DB::table('lich_su_trang_thai_don_hang')->insert(['id_don_hang' => $orderId, 'trang_thai' => 'PENDING']);
            if ($customer !== null) {
                foreach ($stored as $item) {
                    $cart->write($request, $customer, $cartId, array_replace($item, ['quantity' => 0]));
                }
            }

            return $orders->first($this->orderFields());
        }, 3);
        if ($customer === null) {
            $items = $cart->storedItems($request, null);
            if (! $request->session()->has('store.orders.'.$code)) {
                $request->session()->put('store.cart', $items->except($data['items'])->all());
            }
            $request->session()->put('store.orders.'.$code, true);
            $otp->forget($request, 'checkout');
        }

        return response()->json(['order' => $order], 201);
    }

    public function index(Request $request, StoreCart $cart)
    {
        $customer = $cart->customer($request) ?? abort(401, 'Vui lòng đăng nhập.');

        $filters = $request->validate([
            'q' => 'nullable|string|max:255',
            'status' => 'nullable|in:processing,shipping,delivered,cancelled',
        ]);
        $orders = DB::table('don_hang')->where('id_khach_hang', $customer->id);
        $states = match ($filters['status'] ?? null) {
            'processing' => ['PENDING', 'CONFIRMED', 'PROCESSING'],
            'shipping' => ['SHIPPING'],
            'delivered' => ['DELIVERED'],
            'cancelled' => ['CANCELLED'],
            default => [],
        };
        if ($states !== []) {
            $orders->whereIn('trang_thai', $states);
        }
        if (filled($filters['q'] ?? null)) {
            $term = '%'.$filters['q'].'%';
            $orders->where(function (Builder $query) use ($term) {
                $query->whereLike('ma_don_hang', $term)->orWhereExists(function (Builder $line) use ($term) {
                    $line->selectRaw('1')->from('chi_tiet_don_hang')->whereColumn('id_don_hang', 'don_hang.id')
                        ->whereLike('ten_san_pham', $term);
                });
            });
        }

        return $orders->orderByDesc('id')->paginate(10, $this->orderFields())->withQueryString();
    }

    public function sendLookupCode(Request $request, StoreOtp $otp): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['nullable', 'required_without:code', 'prohibits:code', 'string', CustomerController::PHONE_RULE],
            'code' => ['nullable', 'required_without:phone', 'string', 'max:255', 'regex:/\A[A-Za-z0-9_-]+\z/'],
        ]);

        $code = $data['code'] ?? null;
        $orders = DB::table('don_hang')->whereNull('id_khach_hang');
        $phone = $code === null
            ? $orders->where('sdt_khach_hang', $data['phone'])->value('sdt_khach_hang')
            : $orders->where('ma_don_hang', $code)->value('sdt_khach_hang');

        // A lookup with no match gets the same challenge response and cannot grant access.
        $challenge = $otp->issue($request, self::LOOKUP_OTP, $phone);
        $request->session()->forget('store.order_lookup.access');
        $request->session()->put('store.order_lookup.challenge', ['phone' => $phone, 'code' => $code]);

        return response()->json($challenge)->header('Cache-Control', 'no-store');
    }

    public function verifyLookupCode(Request $request, StoreOtp $otp): JsonResponse
    {
        $data = $request->validate(['otp' => 'required|digits:6']);
        $challenge = $request->session()->get('store.order_lookup.challenge');
        if (! isset($challenge['phone'])) {
            throw ValidationException::withMessages(['otp' => 'Mã OTP không hợp lệ hoặc đã hết hạn.']);
        }

        $otp->verify($request, self::LOOKUP_OTP, $challenge['phone'], $data['otp']);
        $otp->forget($request, self::LOOKUP_OTP);
        $request->session()->forget('store.order_lookup.challenge');
        $request->session()->put('store.order_lookup.access', $challenge + [
            'expires_at' => time() + self::LOOKUP_ACCESS_SECONDS,
        ]);

        return response()->json(['expires_in' => self::LOOKUP_ACCESS_SECONDS])->header('Cache-Control', 'no-store');
    }

    public function lookupOrders(Request $request): JsonResponse
    {
        $access = $this->lookupAccess($request) ?? abort(401, 'Vui lòng xác minh OTP để tra cứu đơn hàng.');
        $orders = DB::table('don_hang')->whereNull('id_khach_hang')->where('sdt_khach_hang', $access['phone']);
        if ($access['code'] !== null) {
            $orders->where('ma_don_hang', $access['code']);
        }

        return response()->json($orders->orderByDesc('id')->paginate(10, $this->orderFields()))
            ->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, StoreCart $cart, string $code): JsonResponse
    {
        $customer = $cart->customer($request);
        $access = $this->lookupAccess($request);
        $order = DB::table('don_hang')->where('ma_don_hang', $code)
            ->first([...$this->orderFields(), 'id_khach_hang', 'sdt_khach_hang']);
        $lookupMatches = $order && $access && $access['phone'] === $order->sdt_khach_hang
            && ($access['code'] === null || $access['code'] === $order->ma_don_hang);
        abort_unless($order && (
            ($customer && $order->id_khach_hang === $customer->id)
            || ($order->id_khach_hang === null && ($request->session()->has('store.orders.'.$code) || $lookupMatches))
        ), 404, 'Không tìm thấy đơn hàng.');
        unset($order->id_khach_hang, $order->sdt_khach_hang);

        return response()->json([
            'order' => $order,
            'items' => DB::table('chi_tiet_don_hang')->where('id_don_hang', $order->id)
                ->orderBy('id')->get(['id', 'ten_san_pham', 'ten_bien_the', 'so_luong', 'don_gia', 'thanh_tien']),
            'history' => DB::table('lich_su_trang_thai_don_hang')->where('id_don_hang', $order->id)
                ->orderBy('id')->get(['id', 'trang_thai', 'ngay_tao'])->unique('trang_thai')->reverse()->values(),
        ])->header('Cache-Control', 'no-store');
    }

    private function lookupAccess(Request $request): ?array
    {
        $access = $request->session()->get('store.order_lookup.access');

        return ($access['expires_at'] ?? 0) > time() ? $access : null;
    }

    private function allocateStock(int $orderId, int $variantId, int $quantity): void
    {
        $variant = DB::table('bien_the_san_pham')->where('id', $variantId);
        $stock = (int) $variant->value('so_luong_ton');
        $lots = DB::table('lo_hang')->where('id_bien_the', $variantId)
            ->where('han_su_dung', '>=', today('Asia/Ho_Chi_Minh')->toDateString())->where('so_luong_con_lai', '>', 0)
            ->orderBy('han_su_dung')->orderBy('id')->lockForUpdate()->get(['id', 'so_luong_con_lai']);
        if ($quantity > min($stock, $lots->sum('so_luong_con_lai'))) {
            throw ValidationException::withMessages(['items' => 'Sản phẩm đã thay đổi tồn kho. Vui lòng kiểm tra lại giỏ hàng.']);
        }
        $remaining = $quantity;
        foreach ($lots as $lot) {
            $take = min($remaining, $lot->so_luong_con_lai);
            DB::table('lo_hang')->where('id', $lot->id)->decrement('so_luong_con_lai', $take, ['ngay_cap_nhat' => now()]);
            DB::table('giao_dich_kho')->insert([
                'id_bien_the' => $variantId, 'id_lo_hang' => $lot->id, 'id_don_hang' => $orderId,
                'loai_giao_dich' => 'EXPORT', 'so_luong_thay_doi' => -$take,
                'ton_truoc' => $stock, 'ton_sau' => $stock - $take,
                'ghi_chu' => 'Giữ tồn khi đặt hàng',
            ]);
            $stock -= $take;
            $remaining -= $take;
            if ($remaining === 0) {
                break;
            }
        }
        $variant->update(['so_luong_ton' => $stock, 'ngay_cap_nhat' => now()]);
    }

    private function selection(Collection $items, array $keys): Collection
    {
        $selected = $items->only($keys);
        if ($selected->count() !== count($keys)) {
            throw ValidationException::withMessages(['items' => 'Có sản phẩm đã bị thay đổi trong giỏ hàng.']);
        }

        return $selected;
    }

    private function summary(Collection $lines): array
    {
        $subtotal = $lines->sum('subtotal');

        return [
            'items' => $lines->values(), 'subtotal' => $subtotal,
            'shipping' => $subtotal >= 1000000 ? ['standard' => 0] : ['standard' => 20000, 'express' => 30000],
        ];
    }

    private function selectionRules(): array
    {
        return [
            'items' => 'required|array|min:1|max:100',
            'items.*' => ['required', 'string', 'distinct', 'regex:/^[1-9][0-9]{0,18}:(LE|THUNG)$/'],
        ];
    }

    private function deliveryRules(): array
    {
        return [
            'address' => 'required|string|max:1000', 'name' => 'required|string|max:255',
            'phone' => ['required', CustomerController::PHONE_RULE], 'email' => 'nullable|email|max:255',
        ];
    }

    private function orderFields(): array
    {
        return ['id', 'ma_don_hang', 'trang_thai', 'trang_thai_thanh_toan', 'phuong_thuc_thanh_toan', 'tien_hang', 'phi_van_chuyen', 'tong_tien', 'ngay_tao'];
    }
}
