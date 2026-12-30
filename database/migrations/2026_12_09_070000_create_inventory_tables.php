<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tạo nhóm bảng kho: lo_hang, giao_dich_kho — theo database/sql/data_mau.sql.
 *
 * `giao_dich_kho` là sổ cái biến động tồn kho (IMPORT/EXPORT/ADJUSTMENT/RETURN),
 * lưu `ton_truoc` và `ton_sau` để đối soát lại số liệu tồn của biến thể.
 *
 * Mỗi bảng và chỉ mục dùng `IF NOT EXISTS`, nên chạy lại an toàn trên database đã có
 * bảng: phần đã tồn tại được bỏ qua, chỉ tạo phần còn thiếu.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $tables = ['giao_dich_kho', 'lo_hang'];

    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS lo_hang (
                id bigint GENERATED ALWAYS AS IDENTITY,
                id_bien_the bigint NOT NULL,
                ma_lo varchar NOT NULL,
                ngay_san_xuat date,
                han_su_dung date NOT NULL,
                so_luong_ban_dau integer NOT NULL,
                so_luong_con_lai integer NOT NULL,
                gia_von numeric,
                ngay_nhap timestamptz NOT NULL DEFAULT now(),
                ngay_tao timestamptz NOT NULL DEFAULT now(),
                ngay_cap_nhat timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT lo_hang_pkey PRIMARY KEY (id),
                CONSTRAINT lo_hang_id_bien_the_fkey FOREIGN KEY (id_bien_the) REFERENCES bien_the_san_pham (id),
                CONSTRAINT lo_hang_gia_von_check CHECK (gia_von >= 0)
            );

            CREATE INDEX IF NOT EXISTS lo_hang_id_bien_the_idx ON lo_hang (id_bien_the);

            CREATE TABLE IF NOT EXISTS giao_dich_kho (
                id bigint GENERATED ALWAYS AS IDENTITY,
                id_bien_the bigint NOT NULL,
                id_lo_hang bigint,
                id_quan_tri_vien bigint,
                id_don_hang bigint,
                loai_giao_dich kieu_giao_dich_kho NOT NULL,
                so_luong_thay_doi integer NOT NULL,
                ton_truoc integer NOT NULL,
                ton_sau integer NOT NULL,
                ghi_chu text,
                ngay_tao timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT giao_dich_kho_pkey PRIMARY KEY (id),
                CONSTRAINT giao_dich_kho_id_bien_the_fkey FOREIGN KEY (id_bien_the) REFERENCES bien_the_san_pham (id),
                CONSTRAINT giao_dich_kho_id_lo_hang_fkey FOREIGN KEY (id_lo_hang) REFERENCES lo_hang (id),
                CONSTRAINT giao_dich_kho_id_quan_tri_vien_fkey FOREIGN KEY (id_quan_tri_vien) REFERENCES quan_tri_vien (id),
                CONSTRAINT giao_dich_kho_id_don_hang_fkey FOREIGN KEY (id_don_hang) REFERENCES don_hang (id),
                CONSTRAINT giao_dich_kho_so_luong_thay_doi_check CHECK (so_luong_thay_doi <> 0)
            );

            CREATE INDEX IF NOT EXISTS giao_dich_kho_id_bien_the_idx ON giao_dich_kho (id_bien_the);
            CREATE INDEX IF NOT EXISTS giao_dich_kho_id_lo_hang_idx ON giao_dich_kho (id_lo_hang);
            CREATE INDEX IF NOT EXISTS giao_dich_kho_id_quan_tri_vien_idx ON giao_dich_kho (id_quan_tri_vien);
            CREATE INDEX IF NOT EXISTS giao_dich_kho_id_don_hang_idx ON giao_dich_kho (id_don_hang);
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
