<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TYPE phuong_thuc_thanh_toan ADD VALUE IF NOT EXISTS 'PAYOS'");
        }

        if (! Schema::hasColumn('don_hang', 'ngay_thanh_toan')) {
            Schema::table('don_hang', function (Blueprint $table) {
                $table->timestampTz('ngay_thanh_toan')->nullable();
            });
        }

        if (! Schema::hasTable('thanh_toan')) {
            Schema::create('thanh_toan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('id_don_hang')->constrained('don_hang')->restrictOnDelete();
                $table->string('phuong_thuc', 24);
                $table->bigInteger('ma_thanh_toan')->unique();
                $table->bigInteger('so_tien');
                $table->bigInteger('da_nhan')->default(0);
                $table->enum('trang_thai', ['PENDING', 'PAID', 'FAILED', 'CANCELLED', 'EXPIRED'])->default('PENDING');
                $table->string('payment_link_id', 100)->nullable()->unique();
                $table->text('checkout_url')->nullable();
                $table->string('ma_giao_dich')->nullable();
                $table->string('can_doi_soat')->nullable();
                $table->timestampTz('ngay_tao')->useCurrent();
                $table->timestampTz('ngay_gui')->nullable();
                $table->timestampTz('ngay_thanh_toan')->nullable();
                $table->timestampTz('het_han_luc');
                $table->timestampTz('ngay_cap_nhat')->useCurrent();
                $table->index(['id_don_hang', 'id']);
                $table->index(['trang_thai', 'ngay_cap_nhat']);
            });
        }
        // Bỏ qua khi chỉ mục đã có; chỉ mục một phần chỉ tạo được sau khi bảng tồn tại.
        if (Schema::hasTable('thanh_toan')) {
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS thanh_toan_active ON thanh_toan (id_don_hang) WHERE trang_thai IN (\'PENDING\',\'PAID\')');
        }

        if (! Schema::hasTable('giao_dich_thanh_toan')) {
            Schema::create('giao_dich_thanh_toan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('id_thanh_toan')->constrained('thanh_toan')->restrictOnDelete();
                $table->index('id_thanh_toan');
                $table->string('ma_giao_dich')->unique();
                $table->bigInteger('so_tien');
                $table->timestampTz('ngay_giao_dich');
                $table->timestampTz('ngay_tao')->useCurrent();
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            // ADD CHECK không có IF NOT EXISTS, kiểm tra pg_constraint để chạy lại an toàn.
            DB::unprepared(<<<'SQL'
                DO $$
                BEGIN
                    IF NOT EXISTS (
                        SELECT 1 FROM pg_constraint
                        WHERE conname = 'thanh_toan_check' AND conrelid = 'thanh_toan'::regclass
                    ) THEN
                        ALTER TABLE thanh_toan ADD CONSTRAINT thanh_toan_check CHECK (
                            so_tien > 0 AND da_nhan >= 0
                            AND (trang_thai <> 'PAID' OR (ngay_thanh_toan IS NOT NULL AND da_nhan >= so_tien))
                        );
                    END IF;

                    IF NOT EXISTS (
                        SELECT 1 FROM pg_constraint
                        WHERE conname = 'giao_dich_thanh_toan_so_tien_check'
                          AND conrelid = 'giao_dich_thanh_toan'::regclass
                    ) THEN
                        ALTER TABLE giao_dich_thanh_toan ADD CONSTRAINT giao_dich_thanh_toan_so_tien_check
                            CHECK (so_tien > 0);
                    END IF;
                END
                $$;
                SQL);
        }
    }

    public function down(): void
    {
        throw new LogicException('Cần migration riêng để bảo toàn lịch sử thanh toán.');
    }
};
