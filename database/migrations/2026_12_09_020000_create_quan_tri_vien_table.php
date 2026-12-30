<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tạo bảng tài khoản quản trị (quan_tri_vien) theo đúng cấu trúc trong data_mau.sql.
 *
 * Bảng này bị nhiều bảng khác tham chiếu (hoa_don, giao_dich_kho,
 * lich_su_trang_thai_don_hang) nên phải chạy trước chúng.
 *
 * Ràng buộc `quan_tri_vien_chi_vai_tro_admin` giữ nguyên trạng thái của
 * database/sql/chi_cho_phep_vai_tro_admin.sql: chỉ tài khoản ADMIN được tạo mới.
 *
 * Dùng `CREATE TABLE IF NOT EXISTS` nên chạy được cả trên database đã có bảng:
 * phần đã tồn tại được bỏ qua thay vì báo lỗi.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS quan_tri_vien (
                id bigint GENERATED ALWAYS AS IDENTITY,
                ten_dang_nhap varchar NOT NULL,
                mat_khau_bam varchar NOT NULL,
                ho_ten varchar NOT NULL,
                email varchar,
                vai_tro kieu_vai_tro NOT NULL DEFAULT 'ADMIN',
                dang_hoat_dong boolean NOT NULL DEFAULT true,
                ngay_tao timestamptz NOT NULL DEFAULT now(),
                ngay_cap_nhat timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT quan_tri_vien_pkey PRIMARY KEY (id),
                CONSTRAINT quan_tri_vien_ten_dang_nhap_key UNIQUE (ten_dang_nhap),
                CONSTRAINT quan_tri_vien_email_key UNIQUE (email),
                CONSTRAINT quan_tri_vien_chi_vai_tro_admin CHECK (vai_tro = 'ADMIN')
            )
            SQL);
    }

    public function down(): void
    {
        if (Schema::hasTable('quan_tri_vien') && DB::table('quan_tri_vien')->exists()) {
            throw new LogicException('Không thể rollback: bảng quan_tri_vien còn dữ liệu. Hãy sao lưu và xoá dữ liệu trước.');
        }

        Schema::dropIfExists('quan_tri_vien');
    }
};
