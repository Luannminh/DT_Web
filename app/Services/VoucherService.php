<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VoucherService
{
    public function calculate(?string $code, int $subtotal, bool $redeem = false): array
    {
        if ($code === null) {
            return ['id_khuyen_mai' => null, 'ma_khuyen_mai' => null, 'tien_giam_gia' => 0];
        }

        $query = DB::table('khuyen_mai')->where('ma', strtoupper($code));
        if ($redeem) {
            $query->lockForUpdate();
        }
        $voucher = $query->first();
        $now = CarbonImmutable::now();
        $error = match (true) {
            ! $voucher || ! $voucher->dang_hoat_dong => 'Mã khuyến mãi không khả dụng.',
            $now < CarbonImmutable::parse($voucher->ngay_bat_dau) => 'Mã khuyến mãi chưa có hiệu lực.',
            $now >= CarbonImmutable::parse($voucher->ngay_ket_thuc) => 'Mã khuyến mãi đã hết hạn.',
            $voucher->gioi_han_su_dung !== null && $voucher->so_lan_da_dung >= $voucher->gioi_han_su_dung => 'Mã đã hết lượt sử dụng.',
            $subtotal < $voucher->gia_tri_don_toi_thieu => 'Đơn hàng chưa đạt giá trị tối thiểu.',
            default => null,
        };
        if ($error) {
            throw ValidationException::withMessages(['ma_khuyen_mai' => $error]);
        }

        $amount = match ($voucher->loai_giam_gia) {
            'PERCENTAGE' => round($subtotal * $voucher->gia_tri_giam / 100),
            'FIXED_AMOUNT' => $voucher->gia_tri_giam,
        };
        $discount = (int) min($subtotal, $amount, $voucher->muc_giam_toi_da ?? $subtotal);
        if ($discount <= 0) {
            throw ValidationException::withMessages(['ma_khuyen_mai' => 'Mã không giảm được giá trị đơn này.']);
        }
        if ($redeem) {
            DB::table('khuyen_mai')->where('id', $voucher->id)
                ->increment('so_lan_da_dung', 1, ['ngay_cap_nhat' => $now->toIso8601String()]);
        }

        return ['id_khuyen_mai' => $voucher->id, 'ma_khuyen_mai' => $voucher->ma, 'tien_giam_gia' => $discount];
    }

    public function release(int $id): void
    {
        DB::table('khuyen_mai')->where('id', $id)->where('so_lan_da_dung', '>', 0)
            ->decrement('so_lan_da_dung', 1, ['ngay_cap_nhat' => now()->toIso8601String()]);
    }
}
