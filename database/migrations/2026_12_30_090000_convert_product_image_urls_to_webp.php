<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const BACKUP = 'hinh_anh_san_pham_truoc_webp';

    public function up(): void
    {
        // Giữ URL gốc để rollback đúng cả phần mở rộng và chữ hoa, chữ thường.
        Schema::create(self::BACKUP, function (Blueprint $table) {
            $table->bigInteger('id')->primary();
            $table->text('url_cu');
            $table->text('url_moi');
        });

        $images = DB::table('hinh_anh_san_pham')->select('id', 'url_hinh_anh')->lazyById();

        foreach ($images as $image) {
            $url = preg_replace('/^([^?#]*)\.(?:jpe?g|jfif|png|gif|bmp|avif|tiff?)(?=[?#]|$)/i', '$1.webp', $image->url_hinh_anh);

            if ($url === null || $url === $image->url_hinh_anh) {
                continue;
            }

            $updated = DB::table('hinh_anh_san_pham')
                ->where('id', $image->id)
                ->where('url_hinh_anh', $image->url_hinh_anh)
                ->update(['url_hinh_anh' => $url]);

            if ($updated) {
                DB::table(self::BACKUP)->insert([
                    'id' => $image->id,
                    'url_cu' => $image->url_hinh_anh,
                    'url_moi' => $url,
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach (DB::table(self::BACKUP)->lazyById() as $image) {
            DB::table('hinh_anh_san_pham')
                ->where('id', $image->id)
                ->where('url_hinh_anh', $image->url_moi)
                ->update(['url_hinh_anh' => $image->url_cu]);
        }

        Schema::drop(self::BACKUP);
    }
};
