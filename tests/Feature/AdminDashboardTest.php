<?php

namespace Tests\Feature;

use App\Models\Administrator;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->parse('2026-12-29 18:00:00 UTC'));
        config(['database.default' => 'dashboard_test', 'database.connections.dashboard_test' => [
            'driver' => 'sqlite', 'database' => ':memory:',
        ]]);
        DB::unprepared(<<<'SQL'
            CREATE TABLE don_hang (id INTEGER PRIMARY KEY, ma_don_hang, ten_khach_hang, tong_tien, trang_thai, ngay_tao);
            CREATE TABLE chi_tiet_don_hang (id_don_hang, id_bien_the, so_luong, so_luong_quy_doi);
            CREATE TABLE bien_the_san_pham (id INTEGER PRIMARY KEY, id_san_pham);
            CREATE TABLE san_pham (id INTEGER PRIMARY KEY, ten);
            CREATE TABLE hinh_anh_san_pham (id INTEGER PRIMARY KEY, id_san_pham, url_hinh_anh, la_anh_chinh, thu_tu);
        SQL);
    }

    private function login(): void
    {
        $admin = new Administrator(['vai_tro' => Administrator::ROLE, 'dang_hoat_dong' => true]);
        $admin->id = 1;
        Sanctum::actingAs($admin, ['admin']);
    }

    public function test_only_admins_can_read_the_report(): void
    {
        $this->withoutVite()->get('/admin/dashboard')->assertOk();
        $this->getJson('/api/admin/dashboard')->assertUnauthorized();
        $this->login();
        $this->getJson('/api/admin/dashboard?days=365')->assertUnprocessable();
        $this->getJson('/api/admin/dashboard')->assertOk()->assertJsonCount(30, 'current')
            ->assertJsonCount(30, 'previous')->assertJsonPath('current.29.date', '2026-12-30')
            ->assertJsonPath('current.29.orders', 0)->assertJsonCount(0, 'products')->assertJsonCount(0, 'recent');
    }

    public function test_local_dates_and_sales_are_counted_once_per_order_and_grouped_by_product(): void
    {
        DB::unprepared(<<<'SQL'
            INSERT INTO don_hang VALUES
                (1, 'PREV', 'A', 40, 'DELIVERED', '2026-12-23 16:59:59'),
                (2, 'FIRST', 'B', 100, 'DELIVERED', '2026-12-23 17:00:00'),
                (3, 'OPEN', 'C', 50, 'PENDING', '2026-12-24 13:00:00'),
                (4, 'CANCEL', 'D', 10, 'CANCELLED', '2026-12-29 17:01:00'),
                (5, 'FUTURE', 'E', 80, 'DELIVERED', '2026-12-30 17:00:00'),
                (6, 'SECOND', 'F', 30, 'DELIVERED', '2026-12-27 10:00:00');
            INSERT INTO san_pham VALUES (1, 'Yến');
            INSERT INTO bien_the_san_pham VALUES (1, 1), (2, 1);
            INSERT INTO hinh_anh_san_pham VALUES (1, 1, 'other.png', 0, 1), (2, 1, 'main.png', 1, 2);
            INSERT INTO chi_tiet_don_hang VALUES (1,1,1,2), (2,1,2,6), (2,2,1,1), (3,1,4,1), (4,1,1,1), (5,1,5,1), (6,2,3,1);
        SQL);
        $this->login();
        $this->getJson('/api/admin/dashboard?days=7')->assertOk()
            ->assertJsonCount(7, 'current')->assertJsonCount(7, 'previous')
            ->assertJsonPath('previous.6.revenue', 40)->assertJsonPath('previous.6.units', 2)
            ->assertJsonPath('current.0.date', '2026-12-24')->assertJsonPath('current.0.orders', 2)
            ->assertJsonPath('current.0.revenue', 100)->assertJsonPath('current.0.delivered', 1)
            ->assertJsonPath('current.0.units', 13)->assertJsonPath('current.1.orders', 0)
            ->assertJsonPath('current.6.orders', 1)->assertJsonPath('current.6.revenue', 0)
            ->assertJsonPath('statuses.PENDING', 1)->assertJsonPath('statuses.CANCELLED', 1)
            ->assertJsonPath('statuses.DELIVERED', 2)
            ->assertJsonCount(4, 'recent')->assertJsonPath('recent.0.ma_don_hang', 'CANCEL')
            ->assertJsonCount(1, 'products')->assertJsonPath('products.0.image_url', 'main.png')
            ->assertJsonPath('products.0.units', 16);
    }
}
