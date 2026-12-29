<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tạo nhóm bảng hóa đơn: hoa_don, chi_tiet_hoa_don — theo database/sql/data_mau.sql.
 *
 * Các cột tiền và cột sinh (tong_tien_thue, tong_thanh_toan, tien_truoc_thue,
 * tien_thue, thanh_tien) giữ nguyên công thức trong bản dump để số liệu hóa đơn
 * không bị lệch so với dữ liệu đã phát hành.
 *
 * Mỗi bảng và chỉ mục dùng `IF NOT EXISTS`, nên chạy lại an toàn trên database đã có
 * bảng: phần đã tồn tại được bỏ qua, chỉ tạo phần còn thiếu.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $tables = ['chi_tiet_hoa_don', 'hoa_don'];

    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS hoa_don (
                id bigint GENERATED ALWAYS AS IDENTITY,
                id_don_hang bigint NOT NULL,
                id_quan_tri_vien bigint,
                so_hoa_don varchar,
                trang_thai kieu_trang_thai_hoa_don NOT NULL DEFAULT 'DRAFT',
                ngay_phat_hanh timestamptz,
                ten_nguoi_mua varchar NOT NULL,
                ma_so_thue_nguoi_mua varchar,
                dia_chi_nguoi_mua text,
                email_nguoi_mua varchar,
                ten_nguoi_ban varchar NOT NULL,
                ma_so_thue_nguoi_ban varchar,
                dia_chi_nguoi_ban text NOT NULL,
                tien_hang_chua_thue numeric NOT NULL,
                tien_giam_gia numeric NOT NULL DEFAULT 0,
                phi_van_chuyen_chua_thue numeric NOT NULL DEFAULT 0,
                tien_thue_van_chuyen numeric NOT NULL DEFAULT 0,
                tong_tien_thue numeric NOT NULL,
                tong_thanh_toan numeric GENERATED ALWAYS AS ((tien_hang_chua_thue - tien_giam_gia) + phi_van_chuyen_chua_thue + tong_tien_thue) STORED NOT NULL,
                don_vi_tien_te varchar(3) NOT NULL DEFAULT 'VND',
                ngay_huy timestamptz,
                ly_do_huy text,
                ngay_tao timestamptz NOT NULL DEFAULT now(),
                ngay_cap_nhat timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT hoa_don_pkey PRIMARY KEY (id),
                CONSTRAINT hoa_don_id_don_hang_key UNIQUE (id_don_hang),
                CONSTRAINT hoa_don_so_hoa_don_key UNIQUE (so_hoa_don),
                CONSTRAINT hoa_don_id_don_hang_fkey FOREIGN KEY (id_don_hang) REFERENCES don_hang (id),
                CONSTRAINT hoa_don_id_quan_tri_vien_fkey FOREIGN KEY (id_quan_tri_vien) REFERENCES quan_tri_vien (id),
                CONSTRAINT hoa_don_tien_hang_chua_thue_check CHECK (tien_hang_chua_thue >= 0),
                CONSTRAINT hoa_don_tien_giam_gia_check CHECK (tien_giam_gia >= 0),
                CONSTRAINT hoa_don_phi_van_chuyen_chua_thue_check CHECK (phi_van_chuyen_chua_thue >= 0),
                CONSTRAINT hoa_don_tien_thue_van_chuyen_check CHECK (tien_thue_van_chuyen >= 0),
                CONSTRAINT hoa_don_tong_tien_thue_check CHECK (tong_tien_thue >= 0),
                CONSTRAINT hoa_don_check CHECK (tien_giam_gia <= tien_hang_chua_thue),
                CONSTRAINT hoa_don_check1 CHECK (tong_tien_thue >= tien_thue_van_chuyen),
                CONSTRAINT hoa_don_check2 CHECK (
                    trang_thai <> 'ISSUED'
                    OR (so_hoa_don IS NOT NULL AND btrim(so_hoa_don) <> '' AND ngay_phat_hanh IS NOT NULL)
                ),
                CONSTRAINT hoa_don_check3 CHECK (
                    trang_thai <> 'CANCELLED'
                    OR (ngay_huy IS NOT NULL AND ly_do_huy IS NOT NULL AND btrim(ly_do_huy) <> '')
                ),
                CONSTRAINT hoa_don_don_vi_tien_te_check CHECK (don_vi_tien_te = 'VND')
            );

            CREATE INDEX IF NOT EXISTS hoa_don_id_quan_tri_vien_idx ON hoa_don (id_quan_tri_vien);

            CREATE TABLE IF NOT EXISTS chi_tiet_hoa_don (
                id bigint GENERATED ALWAYS AS IDENTITY,
                id_hoa_don bigint NOT NULL,
                id_chi_tiet_don_hang bigint NOT NULL,
                ten_san_pham varchar NOT NULL,
                ten_bien_the varchar NOT NULL,
                don_vi_tinh varchar NOT NULL,
                so_luong integer NOT NULL,
                don_gia_chua_thue numeric NOT NULL,
                tien_giam_gia numeric NOT NULL DEFAULT 0,
                thue_suat numeric NOT NULL,
                tien_truoc_thue numeric GENERATED ALWAYS AS (so_luong::numeric * don_gia_chua_thue - tien_giam_gia) STORED NOT NULL,
                tien_thue numeric GENERATED ALWAYS AS (
                    round((so_luong::numeric * don_gia_chua_thue - tien_giam_gia) * thue_suat / 100, 0)
                ) STORED NOT NULL,
                thanh_tien numeric GENERATED ALWAYS AS (
                    (so_luong::numeric * don_gia_chua_thue - tien_giam_gia)
                    + round((so_luong::numeric * don_gia_chua_thue - tien_giam_gia) * thue_suat / 100, 0)
                ) STORED NOT NULL,
                CONSTRAINT chi_tiet_hoa_don_pkey PRIMARY KEY (id),
                CONSTRAINT chi_tiet_hoa_don_id_chi_tiet_don_hang_key UNIQUE (id_chi_tiet_don_hang),
                CONSTRAINT chi_tiet_hoa_don_id_hoa_don_fkey FOREIGN KEY (id_hoa_don) REFERENCES hoa_don (id),
                CONSTRAINT chi_tiet_hoa_don_id_chi_tiet_don_hang_fkey FOREIGN KEY (id_chi_tiet_don_hang) REFERENCES chi_tiet_don_hang (id),
                CONSTRAINT chi_tiet_hoa_don_so_luong_check CHECK (so_luong > 0),
                CONSTRAINT chi_tiet_hoa_don_don_gia_chua_thue_check CHECK (don_gia_chua_thue >= 0),
                CONSTRAINT chi_tiet_hoa_don_tien_giam_gia_check CHECK (tien_giam_gia >= 0),
                CONSTRAINT chi_tiet_hoa_don_thue_suat_check CHECK (thue_suat >= 0 AND thue_suat <= 100),
                CONSTRAINT chi_tiet_hoa_don_check CHECK (tien_giam_gia <= so_luong::numeric * don_gia_chua_thue)
            );

            CREATE INDEX IF NOT EXISTS chi_tiet_hoa_don_id_hoa_don_idx ON chi_tiet_hoa_don (id_hoa_don);
            SQL);
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                throw new LogicException("Không thể rollback: bảng {$table} còn dữ liệu. Hãy sao lưu và xoá dữ liệu trước.");
            }
        }

        foreach ($this->tables as $table) {
            Schema::dropIfExists($table);
        }
    }
};
