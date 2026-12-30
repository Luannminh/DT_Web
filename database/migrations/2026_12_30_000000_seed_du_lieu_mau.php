<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// `dt db migrate` không chạy seeder, nên nạp dữ liệu mẫu qua migration khi cửa hàng còn trống.
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql' || app()->environment('testing') || DB::table('san_pham')->exists()) {
            return;
        }

        (new DatabaseSeeder)->run();
    }

    public function down(): void {}
};
