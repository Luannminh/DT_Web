<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tạo nhóm bảng khách hàng: khach_hang, dia_chi_khach_hang, gio_hang,
 * chi_tiet_gio_hang, danh_gia — đúng cấu trúc trong database/sql/data_mau.sql.
 *
 * Cột địa chỉ GHN (tinh_thanh, phuong_xa, ghn_province_id, ghn_ward_id) nằm trong
 * bản dump nên được tạo ngay ở đây. database/sql/bo_sung_thong_tin_ghn.sql vẫn dùng
 * được cho database cũ vì script đó bỏ qua cột đã có.
 *
 * Mỗi bảng và chỉ mục dùng `IF NOT EXISTS`, nên chạy lại an toàn trên database đã có
 * bảng: phần đã tồn tại được bỏ qua, chỉ tạo phần còn thiếu.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $tables = ['chi_tiet_gio_hang', 'gio_hang', 'danh_gia', 'dia_chi_khach_hang', 'khach_hang'];

    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS khach_hang (
                id bigint GENERATED ALWAYS AS IDENTITY,
                ho_ten varchar NOT NULL,
                email varchar,
                so_dien_thoai varchar,
                mat_khau_bam varchar,
                diem_tich_luy integer NOT NULL DEFAULT 0,
                dang_hoat_dong boolean NOT NULL DEFAULT true,
                ngay_tao timestamptz NOT NULL DEFAULT now(),
                ngay_cap_nhat timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT khach_hang_pkey PRIMARY KEY (id),
                CONSTRAINT khach_hang_email_key UNIQUE (email),
                CONSTRAINT khach_hang_so_dien_thoai_key UNIQUE (so_dien_thoai),
                CONSTRAINT khach_hang_diem_tich_luy_check CHECK (diem_tich_luy >= 0)
            );

            CREATE TABLE IF NOT EXISTS dia_chi_khach_hang (
                id bigint GENERATED ALWAYS AS IDENTITY,
                id_khach_hang bigint NOT NULL,
                ten_nguoi_nhan varchar NOT NULL,
                so_dien_thoai varchar NOT NULL,
                dia_chi text NOT NULL,
                la_mac_dinh boolean NOT NULL DEFAULT false,
                ghn_province_id integer,
                ghn_ward_id integer,
                tinh_thanh varchar(255),
                phuong_xa varchar(255),
                CONSTRAINT dia_chi_khach_hang_pkey PRIMARY KEY (id),
                CONSTRAINT dia_chi_khach_hang_id_khach_hang_fkey FOREIGN KEY (id_khach_hang) REFERENCES khach_hang (id),
                CONSTRAINT dia_chi_khach_hang_ghn_province_id_check CHECK (ghn_province_id > 0),
                CONSTRAINT dia_chi_khach_hang_ghn_ward_id_check CHECK (ghn_ward_id > 0)
            );

            CREATE INDEX IF NOT EXISTS dia_chi_khach_hang_id_khach_hang_idx ON dia_chi_khach_hang (id_khach_hang);

            CREATE TABLE IF NOT EXISTS gio_hang (
                id bigint GENERATED ALWAYS AS IDENTITY,
                id_khach_hang bigint NOT NULL,
                ngay_tao timestamptz NOT NULL DEFAULT now(),
                ngay_cap_nhat timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT gio_hang_pkey PRIMARY KEY (id),
                CONSTRAINT gio_hang_id_khach_hang_key UNIQUE (id_khach_hang),
                CONSTRAINT gio_hang_id_khach_hang_fkey FOREIGN KEY (id_khach_hang) REFERENCES khach_hang (id)
            );

            CREATE TABLE IF NOT EXISTS chi_tiet_gio_hang (
                id bigint GENERATED ALWAYS AS IDENTITY,
                id_gio_hang bigint NOT NULL,
                id_bien_the bigint NOT NULL,
                so_luong integer NOT NULL DEFAULT 1,
                don_vi_tinh varchar NOT NULL,
                ngay_tao timestamptz NOT NULL DEFAULT now(),
                ngay_cap_nhat timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT chi_tiet_gio_hang_pkey PRIMARY KEY (id),
                CONSTRAINT chi_tiet_gio_hang_id_gio_hang_id_bien_the_don_vi_tinh_key UNIQUE (id_gio_hang, id_bien_the, don_vi_tinh),
                CONSTRAINT chi_tiet_gio_hang_id_gio_hang_fkey FOREIGN KEY (id_gio_hang) REFERENCES gio_hang (id) ON DELETE CASCADE,
                CONSTRAINT chi_tiet_gio_hang_id_bien_the_fkey FOREIGN KEY (id_bien_the) REFERENCES bien_the_san_pham (id),
                CONSTRAINT chi_tiet_gio_hang_don_vi_tinh_check CHECK (don_vi_tinh IN ('LE', 'THUNG')),
                CONSTRAINT chi_tiet_gio_hang_so_luong_check CHECK (so_luong > 0)
            );

            CREATE INDEX IF NOT EXISTS idx_chi_tiet_gio_hang_bien_the ON chi_tiet_gio_hang (id_bien_the);

            CREATE TABLE IF NOT EXISTS danh_gia (
                id bigint GENERATED ALWAYS AS IDENTITY,
                id_khach_hang bigint NOT NULL,
                id_san_pham bigint NOT NULL,
                so_sao smallint NOT NULL,
                noi_dung text,
                trang_thai boolean NOT NULL DEFAULT true,
                ngay_tao timestamptz NOT NULL DEFAULT now(),
                ngay_cap_nhat timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT danh_gia_pkey PRIMARY KEY (id),
                CONSTRAINT danh_gia_id_khach_hang_id_san_pham_key UNIQUE (id_khach_hang, id_san_pham),
                CONSTRAINT danh_gia_id_khach_hang_fkey FOREIGN KEY (id_khach_hang) REFERENCES khach_hang (id),
                CONSTRAINT danh_gia_id_san_pham_fkey FOREIGN KEY (id_san_pham) REFERENCES san_pham (id),
                CONSTRAINT danh_gia_so_sao_check CHECK (so_sao >= 1 AND so_sao <= 5)
            );

            CREATE INDEX IF NOT EXISTS idx_danh_gia_san_pham ON danh_gia (id_san_pham);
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
