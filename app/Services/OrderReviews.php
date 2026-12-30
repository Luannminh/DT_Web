<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class OrderReviews
{
    // The caller checks order access first, including the guest lookup/session.
    private function owned(int $orderId, object $customer): Builder
    {
        return DB::table('don_hang')->where('id', $orderId)
            ->where(fn (Builder $q) => $q->where('id_khach_hang', $customer->id)
                ->orWhere(fn (Builder $guest) => $guest->whereNull('id_khach_hang')
                    ->where('sdt_khach_hang', $customer->so_dien_thoai)));
    }

    public function forOrder(int $orderId, ?object $customer): array
    {
        if (! $customer) {
            return ['login_required' => true];
        }
        $order = $this->owned($orderId, $customer)->first();
        if (! $order || $order->trang_thai !== 'DELIVERED') {
            return ['wrong_account' => true];
        }

        return ['products' => $this->products($order, $customer)->values()];
    }

    private function products(object $order, object $customer)
    {
        $now = CarbonImmutable::now();
        $delivered = $order->ngay_giao ? CarbonImmutable::parse($order->ngay_giao) : null;
        $deadline = $delivered?->addDays(30);
        $reviews = DB::table('danh_gia')->where('id_don_hang', $order->id)->get()->keyBy('id_san_pham');

        return DB::table('chi_tiet_don_hang as line')
            ->join('bien_the_san_pham as v', 'v.id', '=', 'line.id_bien_the')
            ->where('line.id_don_hang', $order->id)->orderBy('line.id')
            ->get(['v.id_san_pham', 'line.ten_san_pham', 'line.ten_bien_the'])
            ->groupBy('id_san_pham')->map(function ($lines, $id) use ($reviews, $customer, $delivered, $deadline, $now) {
                $review = $reviews->get($id);
                $mine = $review && $review->id_khach_hang == $customer->id;
                $editUntil = $mine ? CarbonImmutable::parse($review->ngay_tao)->addDays(7) : null;

                return [
                    'id' => $id, 'name' => $lines->first()->ten_san_pham,
                    'variants' => $lines->pluck('ten_bien_the')->unique()->implode(', '),
                    'reviewed' => (bool) $review,
                    'rating' => $mine ? $review->so_sao : null, 'content' => $mine ? $review->noi_dung : null,
                    'can_create' => ! $review && $delivered && $now >= $delivered && $now < $deadline,
                    'can_edit' => $mine && ! $review->ngay_sua_danh_gia && $now < $editUntil,
                    'deadline' => ($review ? $editUntil : $deadline)?->toIso8601String(),
                ];
            });
    }

    public function save(int $orderId, object $customer, int $productId, array $data, bool $editing): void
    {
        DB::transaction(function () use ($orderId, $customer, $productId, $data, $editing) {
            // Serialize submissions for this purchase, including different variants.
            $order = $this->owned($orderId, $customer)->lockForUpdate()->first();
            abort_unless($order, 404, 'Không tìm thấy đơn hàng.');
            abort_unless($order->trang_thai === 'DELIVERED', 409, 'Chỉ được đánh giá khi đơn đã giao.');
            $product = $this->products($order, $customer)->get($productId);
            abort_unless($product, 404, 'Sản phẩm không thuộc đơn hàng.');
            $now = now()->toIso8601String();
            $values = ['so_sao' => $data['rating'], 'noi_dung' => $data['content'] ?? null, 'ngay_cap_nhat' => $now];
            if ($editing) {
                abort_unless($product['can_edit'], 409, 'Chỉ được sửa một lần trong 7 ngày sau khi đánh giá.');
                DB::table('danh_gia')->where('id_don_hang', $orderId)->where('id_san_pham', $productId)
                    ->where('id_khach_hang', $customer->id)->update($values + ['ngay_sua_danh_gia' => $now]);

                return;
            }
            abort_if($product['reviewed'], 409, 'Sản phẩm đã được đánh giá trong đơn này.');
            abort_unless($product['can_create'], 409, 'Chỉ được đánh giá trong 30 ngày kể từ khi giao hàng.');
            DB::table('danh_gia')->insert($values + [
                'id_don_hang' => $orderId, 'id_khach_hang' => $customer->id, 'id_san_pham' => $productId,
                'bien_the_da_mua' => $product['variants'], 'ngay_tao' => $now, 'trang_thai' => true,
            ]);
        });
    }
}
