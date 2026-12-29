<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('bien_the_san_pham', 'id_anh_chinh')) {
            DB::statement('ALTER TABLE bien_the_san_pham ADD COLUMN id_anh_chinh BIGINT REFERENCES hinh_anh_san_pham(id) ON DELETE SET NULL');
        }

        // IF NOT EXISTS để chạy lại được khi cột đã có nhưng chỉ mục thì chưa.
        DB::statement('CREATE INDEX IF NOT EXISTS bien_the_anh_chinh_idx ON bien_the_san_pham (id_anh_chinh)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS bien_the_anh_chinh_idx');
        DB::statement('ALTER TABLE bien_the_san_pham DROP COLUMN IF EXISTS id_anh_chinh');
    }
};
