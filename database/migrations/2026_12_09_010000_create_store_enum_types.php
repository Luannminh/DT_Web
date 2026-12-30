<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tạo 7 kiểu ENUM dùng chung của schema cửa hàng.
 *
 * `database/sql/data_mau.sql` (pg_dump) khai báo các kiểu này nhưng trước migration
 * này chưa có migration nào tạo chúng, nên `php artisan migrate` trên database trống
 * không thể tạo được các bảng nghiệp vụ. Migration chỉ chạy trên PostgreSQL.
 *
 * Chạy trước mọi migration tạo bảng nghiệp vụ (xem thứ tự trong tên file).
 * `2026_12_17_130000_create_payments` vẫn thêm giá trị 'PAYOS' bằng
 * `ALTER TYPE ... ADD VALUE IF NOT EXISTS`, câu lệnh này an toàn khi giá trị đã có.
 */
return new class extends Migration
{
    /**
     * Tên kiểu ENUM => danh sách nhãn, giữ đúng thứ tự trong data_mau.sql.
     *
     * @var array<string, list<string>>
     */
    private array $types = [
        'kieu_vai_tro' => ['ADMIN', 'STAFF'],
        'kieu_trang_thai_don_hang' => ['PENDING', 'CONFIRMED', 'PROCESSING', 'SHIPPING', 'DELIVERED', 'CANCELLED'],
        'kieu_trang_thai_hoa_don' => ['DRAFT', 'ISSUED', 'CANCELLED'],
        'kieu_giao_dich_kho' => ['IMPORT', 'EXPORT', 'ADJUSTMENT', 'RETURN'],
        'loai_giam_gia' => ['PERCENTAGE', 'FIXED_AMOUNT'],
        'phuong_thuc_thanh_toan' => ['COD', 'BANK_TRANSFER', 'ONLINE', 'PAYOS'],
        'trang_thai_thanh_toan' => ['UNPAID', 'PAID', 'FAILED', 'REFUNDED'],
    ];

    public function up(): void
    {
        foreach ($this->types as $type => $labels) {
            $values = implode(', ', array_map(fn (string $label): string => "'{$label}'", $labels));

            // CREATE TYPE không có IF NOT EXISTS, kiểm tra pg_type để chạy lại an toàn.
            DB::unprepared(sprintf(<<<'SQL'
                DO $$
                BEGIN
                    IF NOT EXISTS (
                        SELECT 1
                        FROM pg_type AS t
                        JOIN pg_namespace AS n ON n.oid = t.typnamespace
                        WHERE t.typname = '%1$s' AND n.nspname = current_schema()
                    ) THEN
                        CREATE TYPE %1$s AS ENUM (%2$s);
                    END IF;
                END
                $$;
                SQL, $type, $values));
        }
    }

    public function down(): void
    {
        foreach (array_keys($this->types) as $type) {
            // Chỉ xoá kiểu khi không còn cột nào dùng nó, tránh phá schema đang có dữ liệu.
            DB::unprepared(sprintf(<<<'SQL'
                DO $$
                BEGIN
                    IF to_regtype('%1$s') IS NOT NULL
                        AND NOT EXISTS (
                            SELECT 1
                            FROM pg_attribute
                            WHERE atttypid = to_regtype('%1$s')
                              AND attnum > 0
                              AND NOT attisdropped
                        )
                    THEN
                        DROP TYPE %1$s;
                    END IF;
                END
                $$;
                SQL, $type));
        }
    }
};
