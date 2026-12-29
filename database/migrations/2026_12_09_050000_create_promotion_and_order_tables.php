<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tạo nhóm bảng khuyến mãi và đơn hàng: khuyen_mai, don_hang, chi_tiet_don_hang,
 * lich_su_trang_thai_don_hang — theo database/sql/data_mau.sql.
 *
 * Các cột do migration sau bổ sung KHÔNG khai báo ở đây, để chúng vẫn là nguồn duy nhất:
 * - khuyen_mai.pham_vi_ap_dung            (2026_12_17_150000_add_shipping_vouchers)
 * - khuyen_mai.hien_thi_tai_khoan         (2026_12_24_100000_create_customer_vouchers)
 * - don_hang.ngay_thanh_toan              (2026_12_17_130000_create_payments)
 * - don_hang.id_khuyen_mai_van_chuyen,
 *   don_hang.ma_khuyen_mai_van_chuyen,
 *   don_hang.tien_giam_van_chuyen         (2026_12_17_150000_add_shipping_vouchers)
 *
 * `tong_tien` vẫn là cột sinh từ (tien_hang + phi_van_chuyen) - tien_giam_gia, trong đó
 * phi_van_chuyen là phí thực thu sau khi trừ mã vận chuyển.
 *
 * Mỗi bảng và chỉ mục dùng `IF NOT EXISTS`, nên chạy lại an toàn trên database đã có
 * bảng: phần đã tồn tại được bỏ qua, chỉ tạo phần còn thiếu.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $tables = ['lich_su_trang_thai_don_hang', 'chi_tiet_don_hang', 'don_hang', 'khuyen_mai'];

    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS khuyen_mai (
                id bigint GENERATED ALWAYS AS IDENTITY,
                ma varchar NOT NULL,
                ten varchar NOT NULL,
                mo_ta text,
                loai_giam_gia loai_giam_gia NOT NULL,
                gia_tri_giam numeric NOT NULL,
                gia_tri_don_toi_thieu numeric NOT NULL DEFAULT 0,
                muc_giam_toi_da numeric,
                gioi_han_su_dung integer,
                so_lan_da_dung integer NOT NULL DEFAULT 0,
                ngay_bat_dau timestamptz NOT NULL,
                ngay_ket_thuc timestamptz NOT NULL,
                dang_hoat_dong boolean NOT NULL DEFAULT true,
                ngay_tao timestamptz NOT NULL DEFAULT now(),
                ngay_cap_nhat timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT khuyen_mai_pkey PRIMARY KEY (id),
                CONSTRAINT khuyen_mai_ma_key UNIQUE (ma),
                CONSTRAINT khuyen_mai_gia_tri_giam_check CHECK (gia_tri_giam > 0),
                CONSTRAINT khuyen_mai_gia_tri_don_toi_thieu_check CHECK (gia_tri_don_toi_thieu >= 0),
                CONSTRAINT khuyen_mai_muc_giam_toi_da_check CHECK (muc_giam_toi_da > 0)
            );

            CREATE TABLE IF NOT EXISTS don_hang (
                id bigint GENERATED ALWAYS AS IDENTITY,
                ma_don_hang varchar NOT NULL,
                id_khach_hang bigint,
                id_khuyen_mai bigint,
                ma_khuyen_mai varchar,
                ten_khach_hang varchar NOT NULL,
                sdt_khach_hang varchar NOT NULL,
                email_khach_hang varchar,
                dia_chi_giao_hang text NOT NULL,
                tinh_thanh varchar,
                phuong_xa varchar,
                ghi_chu_khach_hang text,
                tien_hang numeric NOT NULL DEFAULT 0,
                phi_van_chuyen numeric NOT NULL DEFAULT 0,
                tien_giam_gia numeric NOT NULL DEFAULT 0,
                tong_tien numeric GENERATED ALWAYS AS ((tien_hang + phi_van_chuyen) - tien_giam_gia) STORED,
                phuong_thuc_thanh_toan phuong_thuc_thanh_toan NOT NULL DEFAULT 'COD',
                trang_thai_thanh_toan trang_thai_thanh_toan NOT NULL DEFAULT 'UNPAID',
                trang_thai kieu_trang_thai_don_hang NOT NULL DEFAULT 'PENDING',
                ngay_xac_nhan timestamptz,
                ngay_giao timestamptz,
                ngay_huy timestamptz,
                ly_do_huy text,
                ngay_tao timestamptz NOT NULL DEFAULT now(),
                ngay_cap_nhat timestamptz NOT NULL DEFAULT now(),
                ghn_province_id integer,
                ghn_ward_id integer,
                ghn_service_type_id integer,
                ghn_order_code varchar(50),
                ghn_weight_gram integer,
                ghn_insurance_value bigint,
                ghn_cod_value bigint,
                ghn_total_fee bigint,
                CONSTRAINT don_hang_pkey PRIMARY KEY (id),
                CONSTRAINT don_hang_ma_don_hang_key UNIQUE (ma_don_hang),
                CONSTRAINT don_hang_id_khach_hang_fkey FOREIGN KEY (id_khach_hang) REFERENCES khach_hang (id),
                CONSTRAINT don_hang_id_khuyen_mai_fkey FOREIGN KEY (id_khuyen_mai) REFERENCES khuyen_mai (id),
                CONSTRAINT don_hang_tien_hang_check CHECK (tien_hang >= 0),
                CONSTRAINT don_hang_phi_van_chuyen_check CHECK (phi_van_chuyen >= 0),
                CONSTRAINT don_hang_sdt_khach_hang_check CHECK (sdt_khach_hang ~ '^0[0-9]{9}$'),
                CONSTRAINT don_hang_ghn_province_id_check CHECK (ghn_province_id > 0),
                CONSTRAINT don_hang_ghn_ward_id_check CHECK (ghn_ward_id > 0),
                CONSTRAINT don_hang_ghn_service_type_id_check CHECK (ghn_service_type_id > 0),
                CONSTRAINT don_hang_ghn_weight_gram_check CHECK (ghn_weight_gram > 0),
                CONSTRAINT don_hang_ghn_insurance_value_check CHECK (ghn_insurance_value >= 0),
                CONSTRAINT don_hang_ghn_cod_value_check CHECK (ghn_cod_value >= 0),
                CONSTRAINT don_hang_ghn_total_fee_check CHECK (ghn_total_fee >= 0)
            );

            CREATE INDEX IF NOT EXISTS don_hang_id_khach_hang_idx ON don_hang (id_khach_hang);
            CREATE INDEX IF NOT EXISTS don_hang_id_khuyen_mai_idx ON don_hang (id_khuyen_mai);

            CREATE TABLE IF NOT EXISTS chi_tiet_don_hang (
                id bigint GENERATED ALWAYS AS IDENTITY,
                id_don_hang bigint NOT NULL,
                id_bien_the bigint NOT NULL,
                ten_san_pham varchar NOT NULL,
                ten_bien_the varchar NOT NULL,
                ma_sku varchar NOT NULL,
                don_vi_tinh varchar NOT NULL,
                so_luong integer NOT NULL,
                don_gia numeric NOT NULL,
                thanh_tien numeric GENERATED ALWAYS AS (so_luong::numeric * don_gia) STORED,
                ngay_tao timestamptz NOT NULL DEFAULT now(),
                so_luong_quy_doi integer NOT NULL DEFAULT 1,
                CONSTRAINT chi_tiet_don_hang_pkey PRIMARY KEY (id),
                CONSTRAINT chi_tiet_don_hang_id_don_hang_fkey FOREIGN KEY (id_don_hang) REFERENCES don_hang (id),
                CONSTRAINT chi_tiet_don_hang_id_bien_the_fkey FOREIGN KEY (id_bien_the) REFERENCES bien_the_san_pham (id),
                CONSTRAINT chi_tiet_don_hang_so_luong_check CHECK (so_luong > 0),
                CONSTRAINT chi_tiet_don_hang_don_gia_check CHECK (don_gia >= 0),
                CONSTRAINT chi_tiet_don_hang_so_luong_quy_doi_check CHECK (so_luong_quy_doi > 0)
            );

            CREATE INDEX IF NOT EXISTS chi_tiet_don_hang_id_don_hang_idx ON chi_tiet_don_hang (id_don_hang);
            CREATE INDEX IF NOT EXISTS chi_tiet_don_hang_id_bien_the_idx ON chi_tiet_don_hang (id_bien_the);

            CREATE TABLE IF NOT EXISTS lich_su_trang_thai_don_hang (
                id bigint GENERATED ALWAYS AS IDENTITY,
                id_don_hang bigint NOT NULL,
                id_quan_tri_vien bigint,
                trang_thai kieu_trang_thai_don_hang NOT NULL,
                ghi_chu text,
                ngay_tao timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT lich_su_trang_thai_don_hang_pkey PRIMARY KEY (id),
                CONSTRAINT lich_su_trang_thai_don_hang_id_don_hang_fkey FOREIGN KEY (id_don_hang) REFERENCES don_hang (id),
                CONSTRAINT lich_su_trang_thai_don_hang_id_quan_tri_vien_fkey FOREIGN KEY (id_quan_tri_vien) REFERENCES quan_tri_vien (id)
            );

            CREATE INDEX IF NOT EXISTS lich_su_trang_thai_don_hang_id_don_hang_idx ON lich_su_trang_thai_don_hang (id_don_hang);
            CREATE INDEX IF NOT EXISTS lich_su_trang_thai_don_hang_id_quan_tri_vien_idx ON lich_su_trang_thai_don_hang (id_quan_tri_vien);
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
