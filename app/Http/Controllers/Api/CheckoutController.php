<?php

namespace App\Http\Controllers\Api;

use App\Services\StoreCart;
use App\Services\StoreOtp;
use App\Services\VoucherService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutController
{
    public function __construct(private VoucherService $vouchers) {}

    public function checkVoucher(Request $request, StoreCart $cart): array
    {
        $request->validate(['ma_khuyen_mai' => 'required']);

        return $this->quote($request, $cart);
    }

    public function quote(Request $request, StoreCart $cart): array
    {
        $data = $request->validate($this->selectionRules());
        $items = $this->selection($cart->storedItems($request, $cart->customer($request)), $data['items']);

        $summary = $this->summary($cart->present($items), $data['ma_khuyen_mai'] ?? null);
        unset($summary['id_khuyen_mai']);

        return $summary;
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
            $summary = $this->summary($lines, $data['ma_khuyen_mai'] ?? null, redeem: true);
            $shipping = $summary['shipping'][$data['shipping']] ?? null;
            if ($shipping === null || $summary['discounted_subtotal'] + $shipping !== (int) $data['expected_total']) {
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
                'id_khuyen_mai' => $summary['id_khuyen_mai'],
                'ma_khuyen_mai' => $summary['ma_khuyen_mai'],
                'tien_giam_gia' => $summary['tien_giam_gia'],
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

    public function show(Request $request, StoreCart $cart, string $code): array
    {
        $customer = $cart->customer($request);
        $order = DB::table('don_hang')->where('ma_don_hang', $code)
            ->first([...$this->orderFields(), 'id_khach_hang']);
        abort_unless($order && (
            ($customer && $order->id_khach_hang === $customer->id)
            || ($order->id_khach_hang === null && $request->session()->has('store.orders.'.$code))
        ), 404, 'Không tìm thấy đơn hàng.');
        unset($order->id_khach_hang);

        return [
            'order' => $order,
            'items' => DB::table('chi_tiet_don_hang')->where('id_don_hang', $order->id)
                ->orderBy('id')->get(['id', 'ten_san_pham', 'ten_bien_the', 'so_luong', 'don_gia', 'thanh_tien']),
            'history' => DB::table('lich_su_trang_thai_don_hang')->where('id_don_hang', $order->id)
                ->orderBy('id')->get(['id', 'trang_thai', 'ngay_tao'])->unique('trang_thai')->reverse()->values(),
        ];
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

    private function summary(Collection $lines, ?string $code, bool $redeem = false): array
    {
        $subtotal = $lines->sum('subtotal');
        $voucher = $this->vouchers->calculate($code, $subtotal, $redeem);

        return $voucher + [
            'discounted_subtotal' => $subtotal - $voucher['tien_giam_gia'],
            'items' => $lines->values(), 'subtotal' => $subtotal,
            'shipping' => $subtotal >= 1000000 ? ['standard' => 0] : ['standard' => 20000, 'express' => 30000],
        ];
    }

    private function selectionRules(): array
    {
        return [
            'items' => 'required|array|min:1|max:100',
            'ma_khuyen_mai' => 'nullable|string|max:50|regex:/^[a-zA-Z0-9_-]+$/D',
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
        return ['id', 'ma_don_hang', 'trang_thai', 'trang_thai_thanh_toan', 'phuong_thuc_thanh_toan',
            'tien_hang', 'ma_khuyen_mai', 'tien_giam_gia', 'phi_van_chuyen', 'tong_tien', 'ngay_tao'];
    }
}
