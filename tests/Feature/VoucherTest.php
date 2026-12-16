<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Services\StoreCart;
use App\Services\StoreOtp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VoucherTest extends TestCase
{
    private const ADMIN = '/api/admin/khuyen-mai';
    private const CHECK = '/api/cua-hang/khuyen-mai/kiem-tra';
    private const PLACE = '/api/cua-hang/dat-hang';
    private const CART = ['items' => ['1:LE'], 'ma_khuyen_mai' => 'sale'];
    private const VOUCHER = [
        'ma' => 'sale', 'ten' => 'Sale', 'loai_giam_gia' => 'PERCENTAGE', 'gia_tri_giam' => 12.5,
        'muc_giam_toi_da' => 10000, 'gioi_han_su_dung' => 1,
        'ngay_bat_dau' => '2026-01-01T00:00:00+07:00', 'ngay_ket_thuc' => '2027-01-01T00:00:00+07:00',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 6, 1));
        config(['database.default' => 'voucher_test', 'database.connections.voucher_test' => [
            'driver' => 'sqlite', 'database' => ':memory:',
        ]]);
        DB::unprepared(<<<'SQL'
            CREATE TABLE khuyen_mai (id INTEGER PRIMARY KEY, ma TEXT UNIQUE, ten TEXT, mo_ta TEXT,
                loai_giam_gia TEXT, gia_tri_giam NUMERIC, gia_tri_don_toi_thieu INTEGER DEFAULT 0,
                muc_giam_toi_da INTEGER, gioi_han_su_dung INTEGER, so_lan_da_dung INTEGER DEFAULT 0,
                ngay_bat_dau TEXT, ngay_ket_thuc TEXT, dang_hoat_dong INTEGER DEFAULT 1, ngay_cap_nhat TEXT);
            CREATE TABLE don_hang (id INTEGER PRIMARY KEY, ma_don_hang TEXT UNIQUE, id_khach_hang, ten_khach_hang,
                sdt_khach_hang, email_khach_hang, dia_chi_giao_hang, tien_hang, id_khuyen_mai INTEGER, ma_khuyen_mai,
                tien_giam_gia, phi_van_chuyen, phuong_thuc_thanh_toan, ngay_tao, ngay_cap_nhat, ngay_huy, ly_do_huy,
                trang_thai DEFAULT 'PENDING', trang_thai_thanh_toan DEFAULT 'UNPAID',
                tong_tien AS (tien_hang + phi_van_chuyen - tien_giam_gia));
            CREATE TABLE bien_the_san_pham (id INTEGER PRIMARY KEY, so_luong_ton, ngay_cap_nhat);
            CREATE TABLE lo_hang (id INTEGER PRIMARY KEY, id_bien_the INTEGER, so_luong_con_lai INTEGER, han_su_dung, ngay_cap_nhat);
            INSERT INTO bien_the_san_pham VALUES (1, 2, NULL);
            INSERT INTO lo_hang VALUES (1, 1, 2, '2030-01-01', NULL);
            CREATE TABLE giao_dich_kho (id_bien_the, id_lo_hang, id_don_hang, id_quan_tri_vien, loai_giao_dich,
                so_luong_thay_doi INTEGER, ton_truoc, ton_sau, ghi_chu);
            CREATE TABLE chi_tiet_don_hang (id INTEGER PRIMARY KEY, id_don_hang, id_bien_the, ten_san_pham,
                ten_bien_the, ma_sku, don_vi_tinh, so_luong, don_gia, so_luong_quy_doi);
            CREATE TABLE lich_su_trang_thai_don_hang (id INTEGER PRIMARY KEY, id_don_hang, id_quan_tri_vien, trang_thai, ghi_chu);
            CREATE TABLE quan_tri_vien (id, ho_ten);
            CREATE TABLE hoa_don (id, id_don_hang);
        SQL);
    }

    private function admin(): void
    {
        $admin = new Administrator(['vai_tro' => 'ADMIN', 'dang_hoat_dong' => true]);
        $admin->id = 1;
        Sanctum::actingAs($admin, ['admin']);
    }

    private function cart(): void
    {
        $this->withSession(['store.cart' => ['1:LE' => ['quantity' => 1]]]);
        $this->partialMock(StoreCart::class)->shouldReceive('present')->andReturn(collect([[
            'variant_id' => 1, 'quantity' => 1, 'factor' => 1, 'stock' => 2, 'price' => 100000,
            'subtotal' => 100000, 'name' => 'A', 'variant' => 'B', 'sku' => 'C', 'label' => 'LE',
        ]]));
    }

    public function test_admin_access_validation_and_lifecycle(): void
    {
        $this->getJson(self::ADMIN)->assertUnauthorized();
        $this->admin();
        $this->postJson(self::ADMIN, self::VOUCHER)->assertCreated()->assertJsonPath('ma', 'SALE');
        $this->postJson(self::ADMIN, self::VOUCHER)->assertJsonValidationErrors('ma');
        $this->patchJson(self::ADMIN.'/1', ['gia_tri_giam' => 101])->assertJsonValidationErrors('gia_tri_giam');
        $this->patchJson(self::ADMIN.'/1', ['ngay_ket_thuc' => self::VOUCHER['ngay_bat_dau']])->assertJsonValidationErrors('ngay_ket_thuc');
        $this->patchJson(self::ADMIN.'/1/trang-thai', ['dang_hoat_dong' => false])->assertOk();
        $this->getJson(self::ADMIN.'?q=sale&dang_hoat_dong=0')->assertJsonPath('total', 1);
        $this->deleteJson(self::ADMIN.'/1')->assertNoContent();
        $this->getJson(self::ADMIN.'/1')->assertNotFound();
    }

    public function test_quotes_respect_limits_and_never_consume_a_use(): void
    {
        $this->admin();
        $this->cart();
        $this->postJson(self::ADMIN, self::VOUCHER)->assertCreated();
        $this->postJson(self::PLACE.'/bao-gia', ['items' => ['1:LE']])->assertJsonPath('discounted_subtotal', 100000);
        $this->postJson(self::CHECK, self::CART)->assertJsonPath('discounted_subtotal', 90000);
        $this->patchJson(self::ADMIN.'/1', ['muc_giam_toi_da' => null])->assertOk();
        $this->postJson(self::CHECK, self::CART)->assertJsonPath('tien_giam_gia', 12500);
        $this->patchJson(self::ADMIN.'/1', ['loai_giam_gia' => 'FIXED_AMOUNT', 'gia_tri_giam' => 110000])->assertOk();
        $this->postJson(self::CHECK, self::CART)->assertJsonPath('discounted_subtotal', 0);
        foreach (['gia_tri_don_toi_thieu' => 100001, 'dang_hoat_dong' => false,
            'ngay_ket_thuc' => '2026-05-01T00:00:00Z', 'ngay_bat_dau' => '2026-07-01T00:00:00Z'] as $key => $value) {
            $this->patchJson(self::ADMIN.'/1', [$key => $value])->assertOk();
            $this->postJson(self::CHECK, self::CART)->assertJsonValidationErrors('ma_khuyen_mai');
            $this->patchJson(self::ADMIN.'/1', [$key => self::VOUCHER[$key] ?? ($key === 'dang_hoat_dong' ? true : 0)])->assertOk();
        }
        $this->assertDatabaseHas('khuyen_mai', ['so_lan_da_dung' => 0]);
    }

    public function test_order_rollback_retry_and_cancellation(): void
    {
        $this->admin();
        $this->cart();
        $this->mock(StoreOtp::class)->shouldIgnoreMissing();
        $this->postJson(self::ADMIN, self::VOUCHER)->assertCreated();
        $order = self::CART + ['name' => 'Test', 'phone' => '0900000000', 'address' => 'Test',
            'payment' => 'COD', 'request_id' => (string) Str::uuid(), 'shipping' => 'standard', 'expected_total' => 110000];
        $this->postJson(self::PLACE, ['expected_total' => 120000] + $order)->assertJsonValidationErrors('expected_total');
        $this->assertDatabaseHas('khuyen_mai', ['so_lan_da_dung' => 0]);
        $this->postJson(self::PLACE, $order)->assertCreated()->assertJsonPath('order.tong_tien', 110000);
        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());
        $this->postJson(self::PLACE, $order)->assertCreated();
        $this->assertDatabaseCount('don_hang', 1);
        $this->assertDatabaseHas('khuyen_mai', ['so_lan_da_dung' => 1]);
        $this->withSession(['store.cart' => ['1:LE' => ['quantity' => 1]]]);
        session()->save();
        $this->postJson(self::CHECK, self::CART)->assertJsonValidationErrors('ma_khuyen_mai');
        for ($i = 0; $i < 2; $i++) {
            $this->patchJson('/api/admin/don-hang/1/trang-thai', ['trang_thai' => 'CANCELLED', 'ghi_chu' => 'Test'])->assertOk();
        }
        $this->assertDatabaseHas('khuyen_mai', ['so_lan_da_dung' => 0]);
        $this->deleteJson(self::ADMIN.'/1')->assertConflict();
    }
}
