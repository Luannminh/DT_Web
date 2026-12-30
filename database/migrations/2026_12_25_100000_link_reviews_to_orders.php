<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const OLD_KEY = 'danh_gia_id_khach_hang_id_san_pham_key';

    public function up(): void
    {
        Schema::table('danh_gia', function (Blueprint $table) {
            $table->dropUnique(self::OLD_KEY);
            // Historical reviews do not identify a specific purchase.
            $table->foreignId('id_don_hang')->nullable()->constrained('don_hang')->restrictOnDelete();
            $table->text('bien_the_da_mua')->nullable();
            $table->timestampTz('ngay_sua_danh_gia')->nullable();
            $table->text('phan_hoi')->nullable();
            $table->timestampTz('ngay_phan_hoi')->nullable();
            $table->unique(['id_don_hang', 'id_san_pham']);
            $table->index(['id_san_pham', 'trang_thai', 'so_sao']);
        });
    }

    public function down(): void
    {
        // Fail before removing any data if repeat purchases conflict with the old constraint.
        Schema::table('danh_gia', function (Blueprint $table) {
            $table->unique(['id_khach_hang', 'id_san_pham'], self::OLD_KEY);
        });
        Schema::table('danh_gia', function (Blueprint $table) {
            $table->dropUnique(['id_don_hang', 'id_san_pham']);
            $table->dropIndex(['id_san_pham', 'trang_thai', 'so_sao']);
            $table->dropConstrainedForeignId('id_don_hang');
            $table->dropColumn(['bien_the_da_mua', 'ngay_sua_danh_gia', 'phan_hoi', 'ngay_phan_hoi']);
        });
    }
};
