<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tạo nhóm bảng danh mục và sản phẩm: danh_muc, san_pham, bien_the_san_pham,
 * hinh_anh_san_pham — đúng cấu trúc trong database/sql/data_mau.sql.
 *
 * Các cột do migration sau bổ sung KHÔNG khai báo ở đây:
 * - bien_the_san_pham.id_anh_chinh (2026_12_23_120000_add_variant_primary_image)
 *
 * Mỗi bảng và chỉ mục dùng `IF NOT EXISTS`, nên chạy lại an toàn trên database đã có
 * bảng (ví dụ database khôi phục từ data_mau.sql): phần đã tồn tại được bỏ qua.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $tables = ['hinh_anh_san_pham', 'bien_the_san_pham', 'san_pham', 'danh_muc'];

    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS danh_muc (
                id bigint GENERATED ALWAYS AS IDENTITY,
                id_danh_muc_cha bigint,
                ten varchar NOT NULL,
                duong_dan varchar NOT NULL,
                mo_ta text,
                url_hinh_anh text,
                thu_tu integer NOT NULL DEFAULT 0,
                dang_hoat_dong boolean NOT NULL DEFAULT true,
                ngay_tao timestamptz NOT NULL DEFAULT now(),
                ngay_cap_nhat timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT danh_muc_pkey PRIMARY KEY (id),
                CONSTRAINT danh_muc_duong_dan_key UNIQUE (duong_dan),
                CONSTRAINT danh_muc_id_danh_muc_cha_fkey FOREIGN KEY (id_danh_muc_cha) REFERENCES danh_muc (id)
            );

            CREATE INDEX IF NOT EXISTS danh_muc_id_danh_muc_cha_idx ON danh_muc (id_danh_muc_cha);

            CREATE TABLE IF NOT EXISTS san_pham (
                id bigint GENERATED ALWAYS AS IDENTITY,
                id_danh_muc bigint NOT NULL,
                ten varchar NOT NULL,
                duong_dan varchar NOT NULL,
                mo_ta_ngan text,
                mo_ta text,
                thuong_hieu varchar,
                noi_bat boolean NOT NULL DEFAULT false,
                dang_hoat_dong boolean NOT NULL DEFAULT true,
                ngay_tao timestamptz NOT NULL DEFAULT now(),
                ngay_cap_nhat timestamptz NOT NULL DEFAULT now(),
                thanh_phan text,
                huong_dan_su_dung text,
                CONSTRAINT san_pham_pkey PRIMARY KEY (id),
                CONSTRAINT san_pham_duong_dan_key UNIQUE (duong_dan),
                CONSTRAINT san_pham_id_danh_muc_fkey FOREIGN KEY (id_danh_muc) REFERENCES danh_muc (id)
            );

            CREATE INDEX IF NOT EXISTS san_pham_id_danh_muc_idx ON san_pham (id_danh_muc);

            CREATE TABLE IF NOT EXISTS bien_the_san_pham (
                id bigint GENERATED ALWAYS AS IDENTITY,
                id_san_pham bigint NOT NULL,
                ma_sku varchar NOT NULL,
                ten_bien_the varchar NOT NULL,
                don_vi_tinh varchar NOT NULL,
                huong_vi varchar,
                khoi_luong_gram numeric,
                the_tich_ml numeric,
                so_luong_dong_goi integer NOT NULL DEFAULT 1,
                gia_ban_le numeric NOT NULL,
                gia_khuyen_mai numeric,
                so_luong_ton integer NOT NULL DEFAULT 0,
                nguong_ton_thap integer NOT NULL DEFAULT 5,
                dang_hoat_dong boolean NOT NULL DEFAULT true,
                ngay_tao timestamptz NOT NULL DEFAULT now(),
                ngay_cap_nhat timestamptz NOT NULL DEFAULT now(),
                quy_cach_dong_goi varchar,
                gia_thung numeric,
                gia_ban_le_chua_vat numeric,
                ma_vach varchar(13),
                chieu_dai_thung_cm numeric(7, 1),
                chieu_rong_thung_cm numeric(7, 1),
                chieu_cao_thung_cm numeric(7, 1),
                khoi_luong_uoc_tinh boolean NOT NULL DEFAULT false,
                CONSTRAINT bien_the_san_pham_pkey PRIMARY KEY (id),
                CONSTRAINT bien_the_san_pham_ma_sku_key UNIQUE (ma_sku),
                CONSTRAINT bien_the_san_pham_id_san_pham_fkey FOREIGN KEY (id_san_pham) REFERENCES san_pham (id),
                CONSTRAINT bien_the_san_pham_gia_ban_le_check CHECK (gia_ban_le > 0),
                CONSTRAINT bien_the_san_pham_gia_thung_check CHECK (gia_thung > 0),
                CONSTRAINT bien_the_san_pham_khoi_luong_gram_check CHECK (khoi_luong_gram > 0),
                CONSTRAINT bien_the_san_pham_the_tich_ml_check CHECK (the_tich_ml > 0),
                CONSTRAINT bien_the_san_pham_chieu_dai_thung_cm_check CHECK (chieu_dai_thung_cm > 0),
                CONSTRAINT bien_the_san_pham_chieu_rong_thung_cm_check CHECK (chieu_rong_thung_cm > 0),
                CONSTRAINT bien_the_san_pham_chieu_cao_thung_cm_check CHECK (chieu_cao_thung_cm > 0),
                CONSTRAINT bien_the_san_pham_so_luong_dong_goi_check CHECK (so_luong_dong_goi > 0),
                CONSTRAINT bien_the_san_pham_so_luong_ton_check CHECK (so_luong_ton >= 0),
                CONSTRAINT bien_the_san_pham_nguong_ton_thap_check CHECK (nguong_ton_thap >= 0)
            );

            CREATE INDEX IF NOT EXISTS bien_the_san_pham_id_san_pham_idx ON bien_the_san_pham (id_san_pham);

            CREATE TABLE IF NOT EXISTS hinh_anh_san_pham (
                id bigint GENERATED ALWAYS AS IDENTITY,
                id_san_pham bigint NOT NULL,
                url_hinh_anh text NOT NULL,
                van_ban_thay_the varchar,
                la_anh_chinh boolean NOT NULL DEFAULT false,
                thu_tu integer NOT NULL DEFAULT 0,
                ngay_tao timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT hinh_anh_san_pham_pkey PRIMARY KEY (id),
                CONSTRAINT hinh_anh_san_pham_id_san_pham_fkey FOREIGN KEY (id_san_pham) REFERENCES san_pham (id)
            );

            CREATE INDEX IF NOT EXISTS hinh_anh_san_pham_id_san_pham_idx ON hinh_anh_san_pham (id_san_pham);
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
