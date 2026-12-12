<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Administrator extends Authenticatable
{
    use HasApiTokens;

    public const ROLE = 'ADMIN';
    public const CREATED_AT = 'ngay_tao';
    public const UPDATED_AT = 'ngay_cap_nhat';

    protected $table = 'quan_tri_vien';

    protected $fillable = ['ten_dang_nhap', 'mat_khau_bam', 'ho_ten', 'vai_tro', 'dang_hoat_dong'];

    protected $hidden = ['mat_khau_bam'];

    protected function casts(): array
    {
        return ['dang_hoat_dong' => 'boolean'];
    }

    public function canManageCatalog(): bool
    {
        return $this->dang_hoat_dong && $this->vai_tro === self::ROLE;
    }
}
